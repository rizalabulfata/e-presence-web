<?php

use App\Http\Controllers\IndexController;
use Illuminate\Support\Facades\Route;

Route::get('/', IndexController::class)->name('home');
Route::redirect('/admin/login-appearance', '/admin/index-login-appearance');
