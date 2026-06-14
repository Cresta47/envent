<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        try {
            $order = Order::create([
                'customer_id' => $request->input('customer_id'),
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            return response()->json($order, 201);
        } catch (UniqueConstraintViolationException $e) {
            // Safely drop duplicated data transmissions caused by upstream timeouts
            // Assume the order already exists with this idempotency key and fetch it
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
            return response()->json($existingOrder, 200);
        }
    }
}
