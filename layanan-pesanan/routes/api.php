<?php

use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\V1\ExternalOrderController;
use App\Http\Controllers\Api\V1\Internal\PesananStatusSnapshotController;
use App\Http\Controllers\Api\V1\KasirAuthController;
use App\Http\Controllers\Api\V1\MenuController as V1MenuController;
use App\Http\Controllers\Api\V1\PesananController;
use App\Http\Middleware\VerifyExternalOrderSignature;
use Illuminate\Support\Facades\Route;

// API lama — tetap dipertahankan
Route::get('/menus', [MenuController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);

// API versi 1
Route::prefix('v1')->group(function () {
    Route::get('/internal/pesanan/status-snapshot', PesananStatusSnapshotController::class)
        ->middleware(['keycloak.jwt', 'oauth.scope:pesanan:status', 'client.throttle'])
        ->name('internal.pesanan.status-snapshot');

    Route::get('/menu', [V1MenuController::class, 'index']);

    Route::post('/kasir/login', [KasirAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/kasir/logout', [KasirAuthController::class, 'logout'])
        ->middleware(['auth:sanctum', 'abilities:kasir', 'cashier']);

    Route::post('/pesanan', [PesananController::class, 'store']);
    Route::post('/pesanan/eksternal', [ExternalOrderController::class, 'store'])
        ->middleware(['throttle:60,1', VerifyExternalOrderSignature::class]);
    Route::get('/pesanan', [PesananController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:kasir', 'cashier']);
    Route::get('/pesanan/{nomor}', [PesananController::class, 'show']);
    Route::post('/pesanan/{nomor}/perubahan-status', [PesananController::class, 'ubahStatus'])
        ->middleware(['auth:sanctum', 'abilities:kasir', 'cashier']);
});
