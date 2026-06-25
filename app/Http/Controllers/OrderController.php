<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;

class OrderController extends Controller
{
    public function ingest(Request $request)
    {
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['error' => 'X-Idempotency-Key header is required'], 400);
        }

        $request->validate([
            'customer_id' => 'required|integer',
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();

            $order = Order::create([
                'customer_id' => $request->input('customer_id'),
                'status' => OrderStatus::PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            if ($request->has('items') && is_array($request->input('items'))) {
                foreach ($request->input('items') as $item) {
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
            }

            DB::commit();

            return response()->json(['message' => 'Order created successfully', 'order' => $order], 201);
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            // Drop duplicate data idempotently
            return response()->json(['message' => 'Order already processed (idempotent request)'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'An error occurred while creating the order: ' . $e->getMessage()], 500);
        }
    }

    public function paymentWebhook(Request $request)
    {
        $signature = $request->header('X-Webhook-Signature');
        $secret = config('services.webhook.secret');

        if (!$signature || !hash_equals($signature, $secret)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $orderId = $request->input('order_id');
        $order = Order::find($orderId);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        try {
            $order->transitionToPaid();
            return response()->json(['message' => 'Order payment successful']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function shippingWebhook(Request $request)
    {
        $signature = $request->header('X-Webhook-Signature');
        $secret = config('services.webhook.secret');

        if (!$signature || !hash_equals($signature, $secret)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $orderId = $request->input('order_id');
        $trackingId = $request->input('tracking_id');
        $status = $request->input('status'); // e.g. shipped, delivered

        $order = Order::find($orderId);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        try {
            if ($status === 'shipped') {
                if (!$trackingId) {
                    return response()->json(['error' => 'Tracking ID is required for shipped status'], 400);
                }
                $order->transitionToShipped($trackingId);
            } elseif ($status === 'delivered') {
                $order->transitionToDelivered();
            }

            return response()->json(['message' => 'Shipping status updated']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
