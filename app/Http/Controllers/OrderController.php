<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            // Allow other items or structures if needed, but for now just validate what is needed.
        ]);

        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'X-Idempotency-Key header is required'], 400);
        }

        try {
            $order = Order::create([
                'customer_id' => $request->input('customer_id'),
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            return response()->json($order, 201);
        } catch (UniqueConstraintViolationException $e) {
            // Idempotent drop of duplicate data
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existingOrder) {
                return response()->json($existingOrder, 200);
            }

            throw $e;
        }
    }
}
