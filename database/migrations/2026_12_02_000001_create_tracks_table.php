<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('artist')->default('Rust AI Studio');
            $table->string('source')->default('ai'); // 'ai' | 'youtube'
            $table->string('genre')->default('lofi');
            $table->unsignedInteger('bpm')->default(92);
            $table->unsignedInteger('duration_sec')->default(18);
            $table->string('audio_url')->nullable();
            $table->string('youtube_id', 32)->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('cover_url')->nullable();
            $table->json('peaks')->nullable();
            $table->float('rust_ms')->nullable();
            $table->unsignedInteger('plays')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracks');
    }
};

