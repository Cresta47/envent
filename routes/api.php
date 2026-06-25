<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\OrderController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [OrderController::class, 'ingest']);
});

Route::post('/webhooks/payment', [OrderController::class, 'paymentWebhook']);
Route::post('/webhooks/shipping', [OrderController::class, 'shippingWebhook']);
