<?php

use App\Http\Controllers\Api\IngestController;
use App\Http\Middleware\VerifyRouterToken;
use Illuminate\Support\Facades\Route;

Route::post('/ingest', [IngestController::class, 'store'])
    ->middleware(['throttle:60,1', VerifyRouterToken::class]);
