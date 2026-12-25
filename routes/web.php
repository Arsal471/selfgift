<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : view('welcome'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('today', 'pages::today')->name('dashboard');
    Route::livewire('days', 'pages::days')->name('days');
    Route::livewire('goals', 'pages::goals')->name('goals');
    Route::livewire('reports', 'pages::reports')->name('reports');
    Route::livewire('timeline', 'pages::timeline')->name('timeline');
    Route::livewire('friends', 'pages::friends')->name('friends');
});

Route::livewire('g/{token}', 'pages::friend-gift')->middleware('throttle:60,1')->name('friend-gift');

require __DIR__.'/settings.php';
