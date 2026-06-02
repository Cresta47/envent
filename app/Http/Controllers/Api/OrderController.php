<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'Idempotency key required', 'errors' => ['x-idempotency-key' => ['Idempotency key required']]], 400);
        }

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $idempotencyKey) {
                $order = Order::create([
                    'customer_id' => $request->customer_id,
                    'status' => \App\Enums\OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($request->items as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }

                return $order;
            });

            return response()->json($order, 201);
        } catch (UniqueConstraintViolationException $e) {
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existingOrder) {
                return response()->json($existingOrder, 200);
            }
            throw $e;
        } catch (QueryException $e) {
            // Fallback for older Laravel or specific SQLite errors if UniqueConstraintViolationException doesn't catch it
            if (($e->getCode() === '23000' || $e->getCode() === '23505') && (str_contains($e->getMessage(), 'idempotency_key') || str_contains($e->getMessage(), 'UNIQUE constraint failed: orders.idempotency_key'))) {
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }
            throw $e;
        }
    }
}
