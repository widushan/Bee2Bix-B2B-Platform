<?php

use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/distributor', [WebAuthController::class, 'distributorDashboard'])
        ->name('distributor.dashboard');

    Route::get('/shop', [WebAuthController::class, 'shopDashboard'])
        ->name('shop.dashboard');
});
