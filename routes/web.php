<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/dashboard-status', [DashboardController::class, 'status'])->name('api.dashboard-status');

    Route::get('/routers', [RouterController::class, 'index'])->name('routers.index');
    Route::post('/routers', [RouterController::class, 'store'])->name('routers.store');
    Route::get('/routers/{router}', [RouterController::class, 'show'])->name('routers.show');
    Route::put('/routers/{router}', [RouterController::class, 'update'])->name('routers.update');
    Route::delete('/routers/{router}', [RouterController::class, 'destroy'])->name('routers.destroy');
    Route::post('/routers/{router}/regenerate-token', [RouterController::class, 'regenerateToken'])
        ->name('routers.regenerate-token');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-notification', [SettingController::class, 'testNotification'])
        ->name('settings.test-notification');
});
