<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], Response::HTTP_BAD_REQUEST);
        }

        $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();

        if ($existingOrder) {
            return response()->json([
                'message' => 'Order already processed',
                'order' => $existingOrder->load('items')
            ], Response::HTTP_OK);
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
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }

                // Initial history log created by changeState logic won't be triggered here,
                // But let's create an initial history for PENDING.
                $order->history()->create([
                    'status' => OrderStatus::PENDING->value,
                    'notes' => 'Order created via API',
                ]);

                return $order;
            });

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order->load('items')
            ], Response::HTTP_CREATED);

        } catch (UniqueConstraintViolationException $e) {
            // Race condition: Another request with the same idempotency key was processed concurrently
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();

            return response()->json([
                'message' => 'Order already processed',
                'order' => $existingOrder->load('items')
            ], Response::HTTP_OK);
        }
    }
}
