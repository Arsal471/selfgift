<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ReminderController;
use App\Support\CartoonArt;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
    Route::get('settings/avatar', AvatarController::class)->name('avatar');
    Route::get('settings/cartoon/{pose}', [AvatarController::class, 'cartoon'])->whereIn('pose', CartoonArt::POSES)->name('cartoon');
    Route::livewire('avatar', 'pages::avatar-maker')->name('avatar.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/reminder', 'pages::settings.reminder')->name('reminder.edit');
    Route::get('settings/reminder/file', ReminderController::class)->name('reminder.download');

    Route::livewire('settings/data', 'pages::settings.data')->name('data.edit');
    Route::get('settings/data/{format}', ExportController::class)->whereIn('format', ['csv', 'json'])
        ->middleware('throttle:20,1')->name('data.export');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
