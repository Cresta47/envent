<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            // other validation rules as needed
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
            if ($idempotencyKey) {
                // Find the existing order matching both idempotency_key and customer_id
                // to prevent IDOR vulnerabilities.
                $existingOrder = Order::where('customer_id', $request->input('customer_id'))
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }
            // If it's a unique constraint violation but not the idempotency key (or IDOR check failed)
            throw $e;
        }
    }
}
