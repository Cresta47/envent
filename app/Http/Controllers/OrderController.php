<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (empty($idempotencyKey)) {
            return response()->json(['message' => 'X-Idempotency-Key header is required'], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            $order = DB::transaction(function () use ($validated, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $validated['customer_id'],
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($validated['items'] as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }

                return $order;
            });

            return response()->json(['id' => $order->id, 'status' => $order->status], 201);
        } catch (UniqueConstraintViolationException $e) {
            // Check if it's the idempotency_key constraint
            if (str_contains($e->getMessage(), 'orders_idempotency_key_unique') || str_contains($e->getMessage(), 'UNIQUE constraint failed: orders.idempotency_key')) {
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
                if ($existingOrder) {
                    return response()->json(['id' => $existingOrder->id, 'status' => $existingOrder->status], 200);
                }
            }

            throw $e;
        }
    }
}
