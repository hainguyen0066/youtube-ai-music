<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RustMusicAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_seeds_vietnamese_ai_tracks_and_renders(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Việt AI Music');

        $this->assertDatabaseHas('tracks', ['youtube_id' => 'NQlEqBgfVW8']);
        $this->assertDatabaseHas('tracks', ['youtube_id' => 'omse9gSptf0']);
    }

    public function test_rust_search_finds_vietnamese_tracks_without_accents(): void
    {
        $this->get('/')->assertOk();

        // Search "duong xa uot mua" (without Vietnamese accents) -> matches "Đường Xa Ướt Mưa"
        $res = $this->getJson('/api/search?q=duong%20xa%20uot%20mua&genre=all');

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['ok', 'rust_ms', 'tracks']);

        $titles = collect($res->json('tracks'))->pluck('youtube_id')->all();
        $this->assertContains('omse9gSptf0', $titles);
    }

    public function test_youtube_import_and_benchmark_endpoints(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'Nhạc AI Việt Nam Test',
                'author_name' => 'AI Music Channel',
                'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
            ], 200),
        ]);

        $yt = $this->postJson('/api/youtube', [
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'genre' => 'bolero',
        ]);

        $yt->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('track.title', 'Nhạc AI Việt Nam Test')
            ->assertJsonPath('track.genre', 'bolero');

        $bench = $this->postJson('/api/benchmark');
        $bench->assertOk()
            ->assertJsonStructure(['samples', 'rust_ms', 'php_ms', 'speedup']);
    }

    public function test_live_youtube_search_returns_parsed_videos(): void
    {
        $fakeYtPayload = json_encode([
            'contents' => [[
                'videoRenderer' => [
                    'videoId' => 'blQzJam6AE0',
                    'title' => ['runs' => [['text' => 'Kẻ Say Tình 2 AI Cover']]],
                    'ownerText' => ['runs' => [['text' => 'LD Media']]],
                    'lengthText' => ['simpleText' => '4:10'],
                    'shortViewCountText' => ['simpleText' => '1.5M views'],
                ],
            ]],
        ]);

        Http::fake([
            'https://www.youtube.com/results*' => Http::response('<script>var ytInitialData = ' . $fakeYtPayload . ';</script>', 200),
        ]);

        $res = $this->getJson('/api/youtube-search?q=ke+say+tinh+2');
        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('results.0.youtube_id', 'blQzJam6AE0')
            ->assertJsonPath('results.0.title', 'Kẻ Say Tình 2 AI Cover');
    }

    public function test_youtube_suggest_returns_autocomplete_list(): void
    {
        Http::fake([
            'https://suggestqueries.google.com/complete/search*' => Http::response([
                'ke say tinh',
                ['ke say tinh 2', 'ke say tinh 2 ai cover', 'ke say tinh 2 remix'],
            ], 200),
        ]);

        $res = $this->getJson('/api/youtube-suggest?q=ke+say+tinh');
        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('suggestions.0', 'ke say tinh 2')
            ->assertJsonPath('suggestions.1', 'ke say tinh 2 ai cover');
    }
}
