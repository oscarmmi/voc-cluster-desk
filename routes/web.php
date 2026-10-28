<?php

use App\Http\Controllers\ThemeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ThemeController::class, 'index'])->name('home');
Route::post('/cluster', [ThemeController::class, 'cluster'])->name('cluster');
Route::post('/themes/{theme}/label', [ThemeController::class, 'label'])->name('themes.label');
