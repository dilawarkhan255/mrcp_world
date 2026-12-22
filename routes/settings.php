<?php

use App\Http\Controllers\Settings\DevicesController;
use App\Http\Controllers\Settings\LeaderboardSettingsController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\ProfilePhotoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');
    Route::post('settings/profile/photo', [ProfilePhotoController::class, 'update'])->middleware('throttle:10,1')->name('profile.photo.update');
    Route::delete('settings/profile/photo', [ProfilePhotoController::class, 'destroy'])->middleware('throttle:10,1')->name('profile.photo.destroy');

    Route::patch('settings/leaderboard', [LeaderboardSettingsController::class, 'update'])->middleware('throttle:10,1')->name('leaderboard.settings');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    // The devices this account is used on (one account, one person: App\Services\DeviceGuard).
    Route::get('settings/devices', [DevicesController::class, 'edit'])->middleware('device')->name('devices.edit');
    Route::delete('settings/devices/{device}', [DevicesController::class, 'destroy'])->whereNumber('device')->middleware(['device', 'throttle:10,1'])->name('devices.destroy');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance');
});
