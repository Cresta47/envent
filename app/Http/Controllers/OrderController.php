<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json([
                'error' => 'X-Idempotency-Key header is required.'
            ], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            // Check if order already exists with this idempotency key
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();

            if ($existingOrder) {
                return response()->json([
                    'message' => 'Order previously processed.',
                    'order' => $existingOrder
                ], 200);
            }

            // Create within transaction to ensure atomicity
            $order = DB::transaction(function () use ($validated, $idempotencyKey) {
                // FirstOrCreate ensures we handle race conditions gracefully by catching duplicate key exceptions
                $order = Order::firstOrCreate(
                    ['idempotency_key' => $idempotencyKey],
                    [
                        'customer_id' => $validated['customer_id'],
                        'status' => OrderStatus::PENDING,
                    ]
                );

                // If the order was just created (it didn't exist before) and has no items
                if ($order->wasRecentlyCreated) {
                    $itemsData = collect($validated['items'])->map(function ($item) use ($order) {
                        return [
                            'product_id' => $item['product_id'],
                            'quantity' => $item['quantity'],
                            'price' => $item['price'],
                        ];
                    });

                    $order->items()->createMany($itemsData->toArray());

                    // Reload the order with items
                    $order->load('items');
                }

                return $order;
            });

            return response()->json([
                'message' => 'Order created successfully.',
                'order' => $order
            ], 201);

        } catch (QueryException $e) {
            // Handle race condition where another transaction inserted the same idempotency key
            if ($e->getCode() === '23000' || $e->getCode() === '23505') { // Integrity constraint violation (unique)
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();
                if ($existingOrder) {
                    return response()->json([
                        'message' => 'Order previously processed.',
                        'order' => $existingOrder
                    ], 200);
                }
            }

            throw $e;
        }
    }
}
