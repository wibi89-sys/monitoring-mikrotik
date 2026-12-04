<?php

use App\Http\Controllers\Api\IngestController;
use App\Http\Middleware\VerifyRouterToken;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:60,1', VerifyRouterToken::class])->group(function (): void {
    Route::post('/ingest', [IngestController::class, 'store']);
    Route::get('/blocked-clients', [IngestController::class, 'blockedClients']);
});
