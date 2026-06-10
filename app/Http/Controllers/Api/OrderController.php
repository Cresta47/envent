<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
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

        try {
            $order = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $request->user()->id, // Assuming customer maps to user for testing or similar
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // Assuming a simplified structure for items
                if ($request->has('items')) {
                    foreach ($request->input('items') as $item) {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $item['product_id'],
                            'quantity' => $item['quantity'],
                            'price' => $item['price'],
                        ]);
                    }
                }

                return $order;
            });

            return response()->json($order->load('items'), 201);
        } catch (UniqueConstraintViolationException $e) {
            // Idempotently drop duplicate payload, but return the existing order if needed or just a success message.
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
            return response()->json($existingOrder->load('items'), 200);
        }
    }
}
