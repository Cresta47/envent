<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
});

// Note: webhook routes typically bypass CSRF but in API they already do. They may also need specific middleware for signature validation.
Route::post('/webhooks/payment', [\App\Http\Controllers\Api\PaymentWebhookController::class, 'handle']);
Route::post('/webhooks/carrier', [\App\Http\Controllers\Api\CarrierWebhookController::class, 'handle']);
