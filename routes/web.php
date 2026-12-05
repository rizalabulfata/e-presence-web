<?php

use App\Http\Controllers\IndexController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', IndexController::class)->name('home');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.switch');
Route::get('/locale/{locale}', [LocaleController::class, 'show'])->name('locale.set');
Route::redirect('/admin/login-appearance', '/admin/index-login-appearance');
