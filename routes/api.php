<?php

use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\V1\ExternalOrderController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use App\Http\Controllers\Api\V1\KasirAuthController;
use App\Http\Controllers\Api\V1\MenuController as V1MenuController;
use App\Http\Controllers\Api\V1\MenuManagementController;
use App\Http\Controllers\Api\V1\PaymentReviewController;
use App\Http\Controllers\Api\V1\PemilikAccountController;
use App\Http\Controllers\Api\V1\PesananController;
use App\Http\Controllers\Api\V1\ToppingController;
use App\Http\Controllers\Api\V1\TwilioWhatsAppController;
use App\Http\Middleware\VerifyExternalOrderSignature;
use Illuminate\Support\Facades\Route;

// API lama — tetap dipertahankan
Route::get('/menus', [MenuController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store'])
    ->middleware(['auth:sanctum', 'active', 'abilities:kasir']);

// API versi 1
Route::prefix('v1')->group(function () {
    Route::get('/menu', [V1MenuController::class, 'index']);
    Route::get('/toppings', [ToppingController::class, 'index']);
    Route::middleware(['auth:sanctum', 'active', 'abilities:pemilik'])->prefix('admin')->group(function () {
        Route::get('/toppings', [ToppingController::class, 'manage']);
        Route::post('/toppings', [ToppingController::class, 'store']);
        Route::patch('/toppings/{topping}', [ToppingController::class, 'update']);
        Route::get('/menu', [MenuManagementController::class, 'index']);
        Route::post('/menu', [MenuManagementController::class, 'store']);
        Route::post('/menu/{menu}', [MenuManagementController::class, 'update'])->whereNumber('menu');
        Route::delete('/menu/{menu}', [MenuManagementController::class, 'destroy'])->whereNumber('menu');
    });

    Route::post('/kasir/login', [KasirAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/kasir/logout', [KasirAuthController::class, 'logout'])
        ->middleware(['auth:sanctum', 'abilities:kasir']);
    Route::middleware(['auth:sanctum', 'active', 'abilities:pemilik'])->prefix('admin')->group(function (): void {
        Route::get('/pembayaran-qris', [PaymentReviewController::class, 'index']);
        Route::post('/pembayaran-qris/{orderId}/konfirmasi', [PaymentReviewController::class, 'confirm'])->whereNumber('orderId');
        Route::post('/pembayaran-qris/{orderId}/tolak', [PaymentReviewController::class, 'reject'])->whereNumber('orderId');
    });
    Route::middleware(['auth:sanctum', 'active', 'abilities:pemilik'])->prefix('pemilik')->group(function (): void {
        Route::get('/akun', [PemilikAccountController::class, 'index']);
        Route::put('/akun/{accountId}', [PemilikAccountController::class, 'update'])->whereNumber('accountId');
    });
    Route::post('/pesanan/{orderId}/pembayaran/qris/ajukan-konfirmasi', [PaymentReviewController::class, 'markAwaitingReview'])
        ->middleware(['auth:sanctum', 'active', 'abilities:kasir'])
        ->whereNumber('orderId');

    Route::post('/pesanan', [PesananController::class, 'store'])
        ->middleware(['auth:sanctum', 'active', 'abilities:kasir']);
    Route::post('/pesanan/eksternal', [ExternalOrderController::class, 'store'])
        ->middleware(['throttle:60,1', VerifyExternalOrderSignature::class]);
    // Webhook resmi WhatsApp (Meta): verifikasi challenge + pesan masuk bertanda tangan.
    Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:120,1');
    // Webhook WhatsApp via Twilio Sandbox: pesan form-encoded bertanda tangan X-Twilio-Signature.
    Route::post('/webhook/twilio', [TwilioWhatsAppController::class, 'receive'])->middleware('throttle:120,1');
    Route::get('/pesanan', [PesananController::class, 'index'])
        ->middleware(['auth:sanctum', 'active', 'abilities:kasir']);
    Route::get('/pesanan/{nomor}', [PesananController::class, 'show'])
        ->middleware(['auth:sanctum', 'active', 'abilities:kasir']);
    Route::post('/pesanan/{nomor}/perubahan-status', [PesananController::class, 'ubahStatus'])
        ->middleware(['auth:sanctum', 'active', 'abilities:kasir']);
});
