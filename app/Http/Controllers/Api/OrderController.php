<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Enums\OrderStatus;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $validated['customer_id'],
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // The PRD mandates that manual or automated mutations log in OrderHistory.
                // The transition methods do this automatically, but for creation, we must do it manually.
                $order->history()->create([
                    'status' => OrderStatus::PENDING->value,
                    'notes' => 'Order created via API',
                ]);

                foreach ($validated['items'] as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
            });

            return response()->json(['message' => 'Order created successfully'], 201);

        } catch (UniqueConstraintViolationException $e) {
            // Idempotency key violation, safely ignore and return success
            return response()->json(['message' => 'Order already processed idempotently'], 200);
        }
    }

    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        $order = Order::findOrFail($id);

        $order->transitionToCancelled($validated['reason'] ?? null);

        // Dispatch an event to trigger a refund job according to PRD
        event(new \App\Events\OrderCancelled($order));

        return response()->json(['message' => 'Order cancelled successfully']);
    }
}
