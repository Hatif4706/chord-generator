<?php

use App\Http\Controllers\MusicGeneratorController;
use Illuminate\Support\Facades\Route;

// Redirect root ke halaman music generator
Route::get('/', function () {
    return redirect()->route('music.index');
});

Route::prefix('music')->name('music.')->group(function () {
    Route::get('/',                         [MusicGeneratorController::class, 'index'])        ->name('index');
    Route::get('/api-status',               [MusicGeneratorController::class, 'apiStatus'])    ->name('api-status');
    Route::post('/generate',                [MusicGeneratorController::class, 'generate'])     ->name('generate');
    // Pola nama file menutup path traversal (mis. C:\... atau ..)
    Route::get('/audio/{filename}',         [MusicGeneratorController::class, 'serveAudio'])   ->name('audio')
        ->where('filename', '[A-Za-z0-9_]+\.mp3');
    Route::get('/history',                  [MusicGeneratorController::class, 'historyList'])  ->name('history.list');
    Route::delete('/history/{history}',     [MusicGeneratorController::class, 'deleteHistory'])->name('history.delete')
        ->whereNumber('history');
});
