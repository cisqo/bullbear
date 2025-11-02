<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VoteController;


// 🏠 Page principale : les boutons Bull / Bear
Route::get('/', [VoteController::class, 'index']);

// 📨 Envoi d’un vote (requête POST)
Route::post('/vote', [VoteController::class, 'store'])->middleware('throttle:10,1');

// 📊 Récupération des statistiques
Route::get('/stats', [VoteController::class, 'stats']);

Route::get('/series', [VoteController::class, 'series']);

Route::get('/btc-series', [VoteController::class, 'btcSeries']);

Route::middleware([])->group(function () {
    Route::get('/me/votes', [VoteController::class, 'myVotes'])->name('me.votes');
    Route::get('/community', [VoteController::class, 'community'])->name('community');
    Route::get('/share', [VoteController::class, 'share'])->name('share');
});
