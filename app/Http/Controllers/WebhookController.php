<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Exception;

class WebhookController extends Controller
{
    private function validateSignature(Request $request)
    {
        $signature = $request->header('X-Webhook-Signature');
        $secret = config('services.webhook.secret');

        if (!$signature || !$secret) {
            return false;
        }

        $payload = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    public function payment(Request $request)
    {
        if (!$this->validateSignature($request)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|string|in:success',
        ]);

        try {
            $order = Order::findOrFail($validated['order_id']);
            $order->transitionToPaid();

            return response()->json(['message' => 'Payment processed successfully']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function shipping(Request $request)
    {
        if (!$this->validateSignature($request)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'tracking_id' => 'required|string',
        ]);

        try {
            $order = Order::findOrFail($validated['order_id']);
            $order->transitionToShipped($validated['tracking_id']);

            return response()->json(['message' => 'Shipping processed successfully']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
