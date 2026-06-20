<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Exception;

class OrderController extends Controller
{
    public function store(Request $request, InventoryService $inventoryService)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            $order = DB::transaction(function () use ($validated, $idempotencyKey, $inventoryService) {
                $order = Order::create([
                    'customer_id' => $validated['customer_id'],
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($validated['items'] as $item) {
                    $product = \App\Models\Product::find($item['product_id']);
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $product->price,
                    ]);
                }

                $inventoryService->reserveForOrder($order);

                return $order->load('items');
            });

            return response()->json($order, 201);

        } catch (UniqueConstraintViolationException $e) {
            // Handle idempotency gracefully
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)
                ->with('items')
                ->first();

            if ($existingOrder) {
                return response()->json($existingOrder, 200);
            }

            // Re-throw if it wasn't the idempotency key (edge case)
            throw $e;
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
