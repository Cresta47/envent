<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class WebhookController extends Controller
{
    public function handlePaymentWebhook(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|string|in:paid,succeeded',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        if ($validated['status'] === 'paid' || $validated['status'] === 'succeeded') {
            try {
                $order->transitionToPaid();
                return response()->json(['message' => 'Order marked as paid'], 200);
            } catch (\Exception $e) {
                return response()->json(['message' => $e->getMessage()], 400);
            }
        }

        return response()->json(['message' => 'Ignored'], 200);
    }
}
