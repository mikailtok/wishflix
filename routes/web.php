<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index'])
    ->name('home');

Route::get('/game/{id}', [GameController::class, 'show'])
    ->whereNumber('id')
    ->name('games.show');

Route::resource('games', GameController::class)->except(['index', 'show']);
Route::resource('categories', CategoryController::class)->except(['show']);
Route::resource('platforms', PlatformController::class)->except(['show']);

Route::get('/wishlist', [GameController::class, 'wishlist'])
    ->name('wishlist');

Route::get('/login', [GameController::class, 'login'])
    ->name('login');


