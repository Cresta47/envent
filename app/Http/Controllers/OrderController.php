<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json([
                'message' => 'Missing X-Idempotency-Key header'
            ], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        // Check if an order with this key already exists
        $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();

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
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }

                return $order->load('items');
            });

            return response()->json($order, 201);
        } catch (QueryException $e) {
            // Error code 23000 indicates an integrity constraint violation, which usually
            // happens if the idempotency_key is duplicated simultaneously due to a race condition.
            if ($e->getCode() == '23000' || $e->getCode() == '23505') {
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();
                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }

            throw $e;
        }
    }
}
