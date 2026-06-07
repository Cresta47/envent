<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $idempotencyKey = $request->header('X-Idempotency-Key');
        if (!$idempotencyKey) {
            return response()->json(['message' => 'X-Idempotency-Key header is required'], 400);
        }

        try {
            DB::beginTransaction();

            $order = Order::create([
                'customer_id' => $validated['customer_id'],
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($validated['items'] as $item) {
                $order->items()->create($item);
            }

            $order->history()->create([
                'status' => OrderStatus::PENDING->value,
                'notes' => 'Order received via API',
            ]);

            DB::commit();

            return response()->json(['message' => 'Order created successfully', 'order' => $order], 201);
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            // Idempotent return - the order was already received
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
            return response()->json(['message' => 'Order already exists', 'order' => $existingOrder], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create order', 'error' => $e->getMessage()], 500);
        }
    }
}
