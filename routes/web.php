<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StyleguideController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('styleguide', StyleguideController::class)
    ->middleware(['auth', 'verified'])
    ->name('styleguide');

require __DIR__.'/auth.php';
