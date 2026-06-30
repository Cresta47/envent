<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        $customerId = $request->input('customer_id');

        // Scope by customer_id and idempotency_key to prevent IDOR
        $existingOrder = Order::where('customer_id', $customerId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOrder) {
            return response()->json([
                'message' => 'Order already created',
                'order_id' => $existingOrder->id
            ], 200); // Or 409 depending on standard, but usually 200 for idempotent retries
        }

        try {
            $order = Order::create([
                'customer_id' => $customerId,
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            // create items...
            $order->items()->createMany($request->input('items', []));

            return response()->json([
                'message' => 'Order created successfully',
                'order_id' => $order->id
            ], 201);

        } catch (UniqueConstraintViolationException $e) {
            // Drop duplicate safely
            return response()->json([
                'message' => 'Order already created',
                // Cannot easily return order_id here without re-querying, but standard is just a success response
            ], 200);
        }
    }
}
