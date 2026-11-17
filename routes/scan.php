<?php

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    /** @var School|null $school */
    $school = app(CurrentSchool::class)->school() ?? School::first();

    return Inertia::render('Scanner', [
        'mode' => 'kiosk',
        'deviceStatus' => 'ready',
        'theme' => $school?->getScannerTheme() ?? 'playful',
    ]);
})->name('index');

Route::get('/manifest.json', function () {
    return response()->file(public_path('pwa/manifest.json'), [
        'Content-Type' => 'application/manifest+json',
    ]);
})->name('manifest');

Route::get('/sw.js', function () {
    return response()->file(public_path('pwa/sw.js'), [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/scan',
    ]);
})->name('sw');
