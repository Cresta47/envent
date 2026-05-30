<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderIngestionRequest;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class OrderIngestionController extends Controller
{
    public function store(OrderIngestionRequest $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        try {
            $order = DB::transaction(function () use ($request, $idempotencyKey) {
                // First check if the order with this idempotency key already exists
                // We don't rely only on unique constraint here to avoid incrementing ID gaps and exceptions,
                // but we also catch the exception in case of a race condition.
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
                if ($existingOrder) {
                    return $existingOrder;
                }

                $order = Order::create([
                    'customer_id' => $request->customer_id,
                    'status' => OrderStatus::PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // Create history for pending state
                $order->history()->create([
                    'status' => OrderStatus::PENDING->value,
                    'notes' => 'Order created',
                ]);

                $items = collect($request->items)->map(function ($item) {
                    return [
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ];
                });

                $order->items()->createMany($items->toArray());

                return $order->load('items');
            });

            // Dispatch event and job
            \App\Events\OrderIngested::dispatch($order);
            \App\Jobs\ProcessOrderIngestion::dispatch($order);

            return response()->json($order, 201);

        } catch (QueryException $e) {
            // Check if it's a unique constraint violation for idempotency_key
            $errorCode = $e->errorInfo[1];
            if ($errorCode == 1062 || $errorCode == 19 || strpos($e->getMessage(), 'Unique violation') !== false || strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
                // Fetch the existing order and return it
                $existingOrder = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();
                if ($existingOrder) {
                    return response()->json($existingOrder, 200);
                }
            }

            throw $e;
        }
    }
}
