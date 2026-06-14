<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        // Simple signature verification placeholder.
        // In a real application, you'd use a robust HMAC signature check against a secret from config.
        $signature = $request->header('X-Webhook-Signature');
        if (!$signature || $signature !== env('WEBHOOK_SECRET', 'test-secret')) {
            abort(401, 'Unauthorized');
        }

        $order = Order::findOrFail($request->input('order_id'));
        $order->transitionToPaid();

        return response()->json(['message' => 'Payment received']);
    }

    public function shipping(Request $request)
    {
        // Simple signature verification placeholder.
        $signature = $request->header('X-Webhook-Signature');
        if (!$signature || $signature !== env('WEBHOOK_SECRET', 'test-secret')) {
            abort(401, 'Unauthorized');
        }

        $order = Order::findOrFail($request->input('order_id'));
        $order->transitionToShipped($request->input('tracking_id'));

        return response()->json(['message' => 'Shipping status updated']);
    }
}
