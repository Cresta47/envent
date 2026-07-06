<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WebhookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
});

Route::middleware('verify.webhook')->group(function () {
    Route::post('/webhooks/payment', [WebhookController::class, 'payment']);
    Route::post('/webhooks/shipping', [WebhookController::class, 'shipping']);
});
