<?php

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Http\Controllers\SubjectScanController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    /** @var School|null $school */
    $school = app(CurrentSchool::class)->school() ?? School::first();

    return Inertia::render('Scanner', [
        'mode' => 'kiosk',
        'deviceStatus' => 'ready',
        'theme' => $school?->getScannerTheme() ?? 'playful',
        'timezone' => $school?->timezone ?? 'Asia/Jakarta',
        'schoolName' => $school?->name ?? config('app.name', 'SchoolAbsen'),
    ]);
})->name('index');

Route::get('/manifest.json', function () {
    $manifest = json_decode((string) file_get_contents(public_path('pwa/manifest.json')), true);
    $appName = (string) config('app.name', 'SchoolAbsen');

    if (is_array($manifest)) {
        $manifest['name'] = $appName.' Scanner';
        $manifest['short_name'] = $appName;
    }

    return response()->json($manifest ?? [], 200, [
        'Content-Type' => 'application/manifest+json',
    ]);
})->name('manifest');

Route::get('/sw.js', function () {
    return response()->file(public_path('pwa/sw.js'), [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/scan',
    ]);
})->name('sw');

// Subject-specific attendance scanning (/scan/{code})
Route::middleware(['web'])->group(function () {
    Route::get('/{code}', [SubjectScanController::class, 'show'])
        ->where('code', '[a-z0-9\-]+')
        ->name('subject');
    Route::post('/{code}/toggle', [SubjectScanController::class, 'toggleSession'])
        ->where('code', '[a-z0-9\-]+')
        ->name('subject.toggle');
    Route::post('/{code}/tap', [SubjectScanController::class, 'tap'])
        ->where('code', '[a-z0-9\-]+')
        ->name('subject.tap');
    Route::post('/{code}/mark-manual', [SubjectScanController::class, 'markManual'])
        ->where('code', '[a-z0-9\-]+')
        ->name('subject.mark-manual');
});
