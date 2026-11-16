<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\InspectionPhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StyleguideController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('styleguide', StyleguideController::class)
    ->middleware(['auth', 'verified'])
    ->name('styleguide');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::resource('users', UserController::class);

    Route::resource('equipment', EquipmentController::class)->except(['show', 'destroy']);
    Route::patch('equipment/{equipment}/retire', [EquipmentController::class, 'retire'])->name('equipment.retire');

    Route::get('customers/search', [CustomerController::class, 'search'])->name('customers.search');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::get('bookings/available-equipment', [BookingController::class, 'availableEquipment'])->name('bookings.available-equipment');
    Route::get('bookings/calendar', [BookingController::class, 'calendar'])->name('bookings.calendar');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::put('bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status.update');
    Route::post('bookings/{booking}/check-out', [BookingController::class, 'checkOut'])->name('bookings.check-out');
    Route::post('bookings/{booking}/return', [BookingController::class, 'return'])->name('bookings.return');

    Route::get('inspection-photos/{photo}', [InspectionPhotoController::class, 'show'])
        ->middleware('signed')
        ->name('inspection-photos.show');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('settings/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('settings/preferences', SettingsController::class)->name('settings.preferences');
});

require __DIR__.'/auth.php';
