<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RouterClientController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\RouterHostController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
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

    Route::get('/clients', [RouterClientController::class, 'globalIndex'])->name('clients.index');
    Route::get('/routers/{router}/clients', [RouterClientController::class, 'index'])->name('routers.clients.index');
    Route::get('/routers/{router}/clients/{client}', [RouterClientController::class, 'show'])->name('routers.clients.show');
    Route::post('/routers/{router}/clients/{client}/toggle-block', [RouterClientController::class, 'toggleBlock'])
        ->name('routers.clients.toggle-block');
    Route::post('/routers/{router}/clients/{client}/limit', [RouterClientController::class, 'updateLimit'])
        ->name('routers.clients.limit');
    Route::delete('/routers/{router}/clients/{client}', [RouterClientController::class, 'destroy'])
        ->name('routers.clients.destroy');

    Route::post('/routers/{router}/hosts', [RouterHostController::class, 'store'])->name('routers.hosts.store');
    Route::put('/routers/{router}/hosts/{host}', [RouterHostController::class, 'update'])->name('routers.hosts.update');
    Route::delete('/routers/{router}/hosts/{host}', [RouterHostController::class, 'destroy'])->name('routers.hosts.destroy');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-notification', [SettingController::class, 'testNotification'])
        ->name('settings.test-notification');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});
