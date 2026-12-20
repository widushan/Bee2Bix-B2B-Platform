<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OnboardingSubmissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('onboarding')->group(function (): void {
    Route::post('/submissions', [OnboardingSubmissionController::class, 'store'])
        ->name('api.onboarding.submissions.store');
});

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    });
});
