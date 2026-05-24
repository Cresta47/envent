<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'Missing X-Idempotency-Key header'], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        // Attempt to find an existing order
        $existingOrder = Order::with('items')->where('idempotency_key', $idempotencyKey)->first();
        if ($existingOrder) {
            return response()->json($existingOrder, 200);
        }

        try {
            $order = DB::transaction(function () use ($validated, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $validated['customer_id'],
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($validated['items'] as $item) {
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }

                return $order->load('items');
            });

            return response()->json($order, 201);
        } catch (UniqueConstraintViolationException $e) {
            // A race condition occurred, another process inserted the order with this idempotency_key
            // between our initial check and the insert. Just fetch it and return.
            $existingOrder = Order::with('items')->where('idempotency_key', $idempotencyKey)->first();
            return response()->json($existingOrder, 200);
        }
    }
}
