<?php

namespace App\Http\Controllers;

use App\Models\Track;
use App\Services\RustMusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class MusicController extends Controller
{
    public function index(): View
    {
        $this->seedVietnameseAiTracks();

        $tracks = Track::query()
            ->orderByDesc('youtube_views')
            ->orderByDesc('id')
            ->get();

        return view('landing', [
            'tracks' => $tracks,
        ]);
    }

    public function search(Request $request, RustMusicService $rust): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $genre = (string) $request->query('genre', 'all');
        $sort = (string) $request->query('sort', 'views_desc');

        $all = Track::query()->latest('id')->get();
        $res = $rust->search($all, $q, $genre);

        $byId = $all->keyBy('id');
        $ordered = collect($res['ids'])
            ->map(fn ($id) => $byId->get($id))
            ->filter();

        if ($q === '') {
            $ordered = match ($sort) {
                'newest' => $ordered->sortByDesc('id'),
                'plays_desc' => $ordered->sortByDesc('plays'),
                default => $ordered->sortByDesc('youtube_views'),
            };
        }

        return response()->json([
            'ok' => true,
            'rust_ms' => $res['rust_ms'],
            'tracks' => $ordered->values(),
        ]);
    }

    public function importYoutube(Request $request): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:500'],
            'genre' => ['nullable', 'string', 'max:40'],
            'youtube_views' => ['nullable', 'integer', 'min:0'],
        ]);

        $videoId = $this->extractYoutubeId($data['url']);
        if (! $videoId) {
            return response()->json([
                'ok' => false,
                'message' => 'Link YouTube không hợp lệ. Vui lòng dán link youtube.com/watch?v=... hoặc youtu.be/...',
            ], 422);
        }

        $existing = Track::query()->where('youtube_id', $videoId)->first();
        if ($existing) {
            return response()->json([
                'ok' => true,
                'track' => $existing,
                'existed' => true,
            ]);
        }

        $title = 'Nhạc AI Việt Nam #' . $videoId;
        $artist = 'YouTube Music AI';
        $cover = "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg";

        try {
            $oembed = Http::timeout(6)->get('https://www.youtube.com/oembed', [
                'url' => "https://www.youtube.com/watch?v={$videoId}",
                'format' => 'json',
            ]);
            if ($oembed->successful()) {
                $json = $oembed->json();
                $title = (string) ($json['title'] ?? $title);
                $artist = (string) ($json['author_name'] ?? $artist);
                $cover = (string) ($json['thumbnail_url'] ?? $cover);
            }
        } catch (\Throwable) {
            // Fallback to default cover
        }

        $track = Track::query()->create([
            'title' => $title,
            'artist' => $artist,
            'source' => 'youtube',
            'genre' => ($data['genre'] ?? null) ?: 'nhac-tre',
            'bpm' => 100,
            'duration_sec' => 240,
            'youtube_id' => $videoId,
            'youtube_url' => "https://www.youtube.com/watch?v={$videoId}",
            'cover_url' => $cover,
            'youtube_views' => (int) ($data['youtube_views'] ?? 0),
        ]);

        return response()->json([
            'ok' => true,
            'track' => $track,
        ]);
    }

    public function destroy(Track $track): JsonResponse
    {
        $track->delete();

        return response()->json(['ok' => true]);
    }

    public function benchmark(RustMusicService $rust): JsonResponse
    {
        return response()->json($rust->benchmark(441_000));
    }

    public function play(Track $track): JsonResponse
    {
        $track->increment('plays');

        return response()->json(['ok' => true, 'plays' => $track->plays]);
    }

    public function youtubeSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['ok' => true, 'suggestions' => []]);
        }

        try {
            $resp = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get('https://suggestqueries.google.com/complete/search', [
                    'client' => 'firefox',
                    'ds' => 'yt',
                    'hl' => 'vi',
                    'q' => $q,
                ]);

            $json = $resp->json();
            $list = is_array($json) && isset($json[1]) && is_array($json[1])
                ? array_values(array_slice(array_map('strval', $json[1]), 0, 8))
                : [];

            return response()->json(['ok' => true, 'suggestions' => $list]);
        } catch (\Throwable) {
            return response()->json(['ok' => true, 'suggestions' => []]);
        }
    }

    public function searchYoutube(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['ok' => true, 'results' => []]);
        }

        try {
            $resp = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept-Language' => 'vi-VN,vi;q=0.9,en;q=0.8',
                ])
                ->get('https://www.youtube.com/results', ['search_query' => $q]);

            if (! $resp->successful()) {
                return response()->json(['ok' => false, 'message' => 'Không kết nối được YouTube.'], 502);
            }

            $html = $resp->body();
            $results = $this->parseYoutubeSearchHtml($html);

            return response()->json([
                'ok' => true,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Lỗi tìm kiếm YouTube: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @return array<int, array{youtube_id: string, title: string, artist: string, duration: string, views: string, cover_url: string}>
     */
    private function parseYoutubeSearchHtml(string $html): array
    {
        $results = [];
        $seen = [];

        if (preg_match('/var ytInitialData = (\{.+?\});<\/script>/s', $html, $m)) {
            $json = json_decode($m[1], true);
            if (is_array($json)) {
                $this->walkVideoRenderers($json, $results, $seen);
            }
        }

        // Fallback regex if ytInitialData layout shifts
        if (empty($results) && preg_match_all('/"videoId":"([a-zA-Z0-9_-]{11})"/', $html, $ids)) {
            foreach (array_unique($ids[1]) as $vid) {
                $results[] = [
                    'youtube_id' => $vid,
                    'title' => 'YouTube Video #' . $vid,
                    'artist' => 'YouTube',
                    'duration' => '',
                    'views' => '',
                    'cover_url' => "https://i.ytimg.com/vi/{$vid}/hqdefault.jpg",
                ];
                if (count($results) >= 12) {
                    break;
                }
            }
        }

        return array_slice($results, 0, 12);
    }

    /**
     * @param  array<mixed>  $node
     * @param  array<int, array<string, string>>  $results
     * @param  array<string, bool>  $seen
     */
    private function walkVideoRenderers(array $node, array &$results, array &$seen): void
    {
        if (count($results) >= 12) {
            return;
        }

        if (isset($node['videoRenderer']) && is_array($node['videoRenderer'])) {
            $v = $node['videoRenderer'];
            $vid = (string) ($v['videoId'] ?? '');
            if ($vid !== '' && ! isset($seen[$vid])) {
                $seen[$vid] = true;
                $title = (string) ($v['title']['runs'][0]['text'] ?? $v['title']['simpleText'] ?? '');
                $artist = (string) ($v['ownerText']['runs'][0]['text'] ?? $v['longBylineText']['runs'][0]['text'] ?? 'YouTube');
                $duration = (string) ($v['lengthText']['simpleText'] ?? '');
                $views = (string) ($v['shortViewCountText']['simpleText'] ?? $v['viewCountText']['simpleText'] ?? '');

                if ($title !== '') {
                    $results[] = [
                        'youtube_id' => $vid,
                        'title' => $title,
                        'artist' => $artist,
                        'duration' => $duration,
                        'views' => $views,
                        'cover_url' => "https://i.ytimg.com/vi/{$vid}/hqdefault.jpg",
                    ];
                }
            }
            return;
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                $this->walkVideoRenderers($child, $results, $seen);
                if (count($results) >= 12) {
                    return;
                }
            }
        }
    }

    private function extractYoutubeId(string $url): ?string
    {
        if (preg_match('/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    private function seedVietnameseAiTracks(): void
    {
        $path = database_path('data/curated_tracks.json');
        if (! is_file($path)) {
            return;
        }

        $curated = json_decode((string) file_get_contents($path), true);
        if (! is_array($curated)) {
            return;
        }

        foreach ($curated as $item) {
            if (empty($item['youtube_id']) || empty($item['title'])) {
                continue;
            }
            $views = (int) ($item['youtube_views'] ?? 0);
            $track = Track::query()->firstOrCreate(
                ['youtube_id' => $item['youtube_id']],
                [
                    'title' => $item['title'],
                    'artist' => $item['artist'] ?? 'YouTube Music AI',
                    'source' => 'youtube',
                    'genre' => $item['genre'] ?? 'nhac-tre',
                    'bpm' => 96,
                    'duration_sec' => 240,
                    'youtube_url' => 'https://www.youtube.com/watch?v=' . $item['youtube_id'],
                    'cover_url' => 'https://i.ytimg.com/vi/' . $item['youtube_id'] . '/hqdefault.jpg',
                    'youtube_views' => $views,
                ]
            );
            if ($views > 0 && (int) $track->youtube_views === 0) {
                $track->update(['youtube_views' => $views]);
            }
        }
    }
}
