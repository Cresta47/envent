<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], Response::HTTP_BAD_REQUEST);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($validated, $idempotencyKey) {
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

                $order->history()->create([
                    'user_id' => auth()->id(),
                    'status' => OrderStatus::PENDING->value,
                    'notes' => 'Order created',
                    'context' => 'API Ingestion',
                ]);

                return response()->json($order->load('items'), Response::HTTP_CREATED);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Idempotently return the existing order
            $order = Order::where('idempotency_key', $idempotencyKey)
                ->where('customer_id', $validated['customer_id'])
                ->with('items')
                ->first();

            if ($order) {
                return response()->json($order, Response::HTTP_OK);
            }
            throw $e;
        }
    }
}
