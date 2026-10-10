<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Scanner', [
        'mode' => 'kiosk',
        'deviceStatus' => 'ready',
    ]);
})->name('index');
