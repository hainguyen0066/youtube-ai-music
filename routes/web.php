<?php

use App\Http\Controllers\MusicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MusicController::class, 'index'])->name('landing');
Route::get('/api/search', [MusicController::class, 'search'])->name('music.search');
Route::get('/api/youtube-search', [MusicController::class, 'searchYoutube'])->name('music.youtube-search');
Route::get('/api/youtube-suggest', [MusicController::class, 'youtubeSuggest'])->name('music.youtube-suggest');
Route::post('/api/youtube', [MusicController::class, 'importYoutube'])->name('music.youtube');
Route::delete('/api/tracks/{track}', [MusicController::class, 'destroy'])->name('music.destroy');
Route::post('/api/benchmark', [MusicController::class, 'benchmark'])->name('music.benchmark');
Route::post('/api/tracks/{track}/play', [MusicController::class, 'play'])->name('music.play');
