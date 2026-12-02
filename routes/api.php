<?php

use App\Http\Controllers\Api\InternalAiPredictionController;
use App\Http\Controllers\Api\LivekitTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:30,1'])->group(function (): void {
    Route::post('/livekit/token', LivekitTokenController::class)->name('api.livekit.token');
});

Route::middleware(['throttle:120,1'])->group(function (): void {
    Route::post('/internal/ai/predictions', InternalAiPredictionController::class)
        ->name('api.internal.ai.predictions');
});
