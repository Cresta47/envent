<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderIngestionController extends Controller
{
    public function store(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'X-Idempotency-Key header is required'], 400);
        }

        $validatedData = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $order = Order::create([
                'customer_id' => $validatedData['customer_id'],
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($validatedData['items'] as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price'],
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order->load('items')
            ], 201);

        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            // Handle duplicate order idempotently only if the existing order is found by idempotency_key
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();

            if ($existingOrder) {
                return response()->json([
                    'message' => 'Order processed idempotently',
                    'order' => $existingOrder
                ], 200);
            }

            // Rethrow the exception if it wasn't the idempotency key causing the violation
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
