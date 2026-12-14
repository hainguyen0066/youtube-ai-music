<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Track extends Model
{
    protected $fillable = [
        'title',
        'artist',
        'source',
        'genre',
        'bpm',
        'duration_sec',
        'audio_url',
        'youtube_id',
        'youtube_url',
        'cover_url',
        'peaks',
        'rust_ms',
        'plays',
        'youtube_views',
    ];

    protected $casts = [
        'peaks' => 'array',
        'rust_ms' => 'float',
    ];
}

