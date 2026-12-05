<?php

use App\Http\Controllers\AppVersionController;
use App\Http\Controllers\GajiSlipController;
use App\Http\Controllers\Auth\GoogleController;
use App\Livewire\ExternalDashboard;
use App\Livewire\ExternalLogin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/unduh/{appVersion}', [AppVersionController::class, 'publicDownload'])->name('app-versions.public');

Route::middleware('auth')->group(function () {
    Route::get('/admin/gaji/{gaji}/slip', GajiSlipController::class)->name('gaji.slip');
    Route::get('/app/download', [AppVersionController::class, 'latest'])->name('app-versions.latest');
    Route::get('/app/versions/{appVersion}/download', [AppVersionController::class, 'download'])->name('app-versions.download');
});

// Google Authentication Routes
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// External Dashboard Routes
Route::prefix('external')->name('external.')->group(function () {
    Route::get('/{token}', ExternalLogin::class)->name('login');
    Route::get('/{token}/dashboard', ExternalDashboard::class)->name('dashboard');
});
