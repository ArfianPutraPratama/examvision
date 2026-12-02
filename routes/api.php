<?php

use App\Http\Controllers\Api\AiFrameController;
use App\Http\Controllers\Api\LivekitTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:30,1'])->group(function (): void {
    Route::post('/livekit/token', LivekitTokenController::class)->name('api.livekit.token');
});

Route::middleware(['web', 'auth', 'role:student', 'throttle:30,1'])->group(function (): void {
    Route::post('/student/attempts/{attempt}/ai/frame', AiFrameController::class)
        ->name('api.student.attempts.ai.frame');
});
