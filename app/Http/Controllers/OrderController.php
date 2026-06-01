<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'X-Idempotency-Key header is required'], 400);
        }

        $validatedData = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            // Allow sending an initial status or default to PENDING
        ]);

        try {
            $order = Order::create([
                'customer_id' => $validatedData['customer_id'],
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            return response()->json($order, 201);
        } catch (QueryException $e) {
            // Check for unique constraint violation which could be 23000.
            // Also need to handle SQLite's unique constraint message for testing environment.
            if ($e->getCode() == '23000' && (str_contains($e->getMessage(), 'orders_idempotency_key_unique') || str_contains($e->getMessage(), 'UNIQUE constraint failed: orders.idempotency_key'))) {
                // If it's a duplicate due to the idempotency key, find and return the existing order
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }
            // Re-throw other integrity constraint violations
            throw $e;
        }
    }
}
