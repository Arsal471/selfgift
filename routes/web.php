<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('today', 'pages::today')->name('dashboard');
    Route::livewire('days', 'pages::days')->name('days');
    Route::livewire('goals', 'pages::goals')->name('goals');
    Route::livewire('reports', 'pages::reports')->name('reports');
    Route::livewire('timeline', 'pages::timeline')->name('timeline');
});

require __DIR__.'/settings.php';
