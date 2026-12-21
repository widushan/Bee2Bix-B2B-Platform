<?php

use App\Http\Controllers\DistributorExportController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/shop', [WebAuthController::class, 'shopDashboard'])
        ->name('shop.dashboard');

    Route::get('/distributor/orders/{order}/invoice', [DistributorExportController::class, 'invoice'])
        ->name('distributor.orders.invoice');

    Route::get('/distributor/grns/{grn}/pdf/{mode?}', [DistributorExportController::class, 'grnPdf'])
        ->whereIn('mode', ['download', 'print', 'stream'])
        ->name('distributor.grns.pdf');

    Route::get('/distributor/reports/export/{type}', [DistributorExportController::class, 'exportReport'])
        ->name('distributor.reports.export');
});
