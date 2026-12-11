<?php

use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index'])
    ->name('home');

Route::get('/game/{id}', [GameController::class, 'show'])
    ->whereNumber('id')
    ->name('games.show');

Route::get('/games/create', [GameController::class, 'create'])
    ->name('games.create');

Route::post('/games', [GameController::class, 'store'])
    ->name('games.store');

Route::get('/games/{id}/edit', [GameController::class, 'edit'])
    ->name('games.edit');

Route::put('/games/{id}', [GameController::class, 'update'])
    ->name('games.update');

Route::delete('/games/{id}', [GameController::class, 'destroy'])
    ->name('games.destroy');

Route::get('/wishlist', [GameController::class, 'wishlist'])
    ->name('wishlist');

Route::get('/login', [GameController::class, 'login'])
    ->name('login');


