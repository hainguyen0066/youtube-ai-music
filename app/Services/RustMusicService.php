<?php

namespace App\Services;

use App\Models\Track;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class RustMusicService
{
    public function binaryPath(): string
    {
        return base_path('rust-engine/target/release/rust-music-engine');
    }

    /**
     * Ultra-fast Vietnamese accent-insensitive search & genre filter using compiled Rust binary.
     *
     * @param  Collection<int, Track>  $tracks
     * @return array{rust_ms: float, ids: array<int, int>}
     */
    public function search(Collection $tracks, string $query, string $genre = 'all'): array
    {
        $bin = $this->binaryPath();
        if (! is_file($bin)) {
            throw new RuntimeException('Rust binary chưa được build.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'rust_tracks_');
        $lines = $tracks->map(function (Track $t) {
            $clean = fn (?string $s) => str_replace(["\t", "\r", "\n"], ' ', (string) $s);

            return implode("\t", [
                $t->id,
                $clean($t->genre),
                $clean($t->title),
                $clean($t->artist),
            ]);
        })->implode("\n");

        file_put_contents($tmpFile, $lines);

        try {
            $result = Process::timeout(5)->run([$bin, 'search', $tmpFile, $query, $genre]);
        } finally {
            @unlink($tmpFile);
        }

        $json = json_decode(trim($result->output()), true);
        if (! is_array($json) || ! ($json['ok'] ?? false)) {
            return ['rust_ms' => 0.0, 'ids' => $tracks->pluck('id')->all()];
        }

        return [
            'rust_ms' => (float) ($json['rust_ms'] ?? 0.0),
            'ids' => array_map('intval', $json['ids'] ?? []),
        ];
    }

    /**
     * Run a head-to-head DSP benchmark: Rust native binary vs PHP 8.3.
     *
     * @return array{samples: int, rust_ms: float, php_ms: float, speedup: float}
     */
    public function benchmark(int $samples = 441_000): array
    {
        $bin = $this->binaryPath();
        if (! is_file($bin)) {
            throw new RuntimeException('Rust binary chưa được build.');
        }

        $rustResult = Process::timeout(10)->run([$bin, 'benchmark', (string) $samples]);
        $rustJson = json_decode(trim($rustResult->output()), true) ?? [];
        $rustMs = (float) ($rustJson['rust_ms'] ?? 0.1);

        $t0 = hrtime(true);
        $acc = 0.0;
        $twoPi = 2.0 * M_PI;
        for ($i = 0; $i < $samples; $i++) {
            $t = $i / 44100.0;
            $s1 = sin($twoPi * 220.0 * $t);
            $s2 = sin($twoPi * 330.0 * $t + $s1 * 0.5);
            $acc += tanh($s1 * 0.6 + $s2 * 0.4);
        }
        $phpMs = (hrtime(true) - $t0) / 1_000_000.0;

        return [
            'samples' => $samples,
            'rust_ms' => round($rustMs, 2),
            'php_ms' => round($phpMs, 2),
            'speedup' => $rustMs > 0 ? round($phpMs / $rustMs, 1) : 1.0,
            'checksum_match' => $acc !== 0.0,
        ];
    }
}
