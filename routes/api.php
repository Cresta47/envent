<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Middleware\VerifyWebhookSignature;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
});

Route::middleware([VerifyWebhookSignature::class])->group(function () {
    Route::post('/webhooks/payment', [WebhookController::class, 'payment']);
    Route::post('/webhooks/shipping', [WebhookController::class, 'shipping']);
});
