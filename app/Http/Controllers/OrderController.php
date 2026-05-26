<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        $validatedData = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            $order = DB::transaction(function () use ($validatedData, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $validatedData['customer_id'],
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($validatedData['items'] as $itemData) {
                    $order->items()->create([
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price' => $itemData['price'],
                    ]);
                }

                $order->history()->create([
                    'status' => OrderStatus::PENDING->value,
                    'notes' => 'Order created',
                ]);

                return $order->load('items');
            });

            return response()->json($order, 201);
        } catch (QueryException $e) {
            // Check for unique constraint violation (SQLSTATE 23000)
            if ($e->getCode() == '23000' || $e->getCode() == '23505') {
                $existingOrder = Order::with('items')->where('idempotency_key', $idempotencyKey)->first();

                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }

            throw $e;
        }
    }
}
