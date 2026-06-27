<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|string|in:success',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        if ($order->status === \App\Enums\OrderStatus::PAID) {
            return response()->json(['message' => 'Payment already processed successfully'], Response::HTTP_OK);
        }

        try {
            $order->transitionToPaid();
        } catch (\App\Exceptions\InvalidStateException $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }

        return response()->json(['message' => 'Payment processed successfully']);
    }

    public function shipping(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'tracking_id' => 'required|string',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        if ($order->status === \App\Enums\OrderStatus::SHIPPED) {
            return response()->json(['message' => 'Shipping already processed successfully'], Response::HTTP_OK);
        }

        try {
            $order->transitionToShipped($validated['tracking_id']);
        } catch (\App\Exceptions\InvalidStateException $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }

        return response()->json(['message' => 'Shipping processed successfully']);
    }

}
