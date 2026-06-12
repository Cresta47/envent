<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WebhookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->post('/orders', [OrderController::class, 'store']);

Route::post('/webhooks/payment', [WebhookController::class, 'handlePayment']);
Route::post('/webhooks/shipping', [WebhookController::class, 'handleShipping']);

Route::middleware('auth:sanctum')->post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
