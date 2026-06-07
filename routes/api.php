<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [\App\Http\Controllers\OrderController::class, 'store']);
});

Route::post('/webhooks/payment', [\App\Http\Controllers\WebhookController::class, 'handlePaymentWebhook']);
