<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        // Typically we would validate signature, but simplified here
        $orderId = $request->input('order_id');
        $status = $request->input('status');

        $order = Order::find($orderId);
        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        if ($status === 'paid') {
            try {
                $order->transitionToPaid();
                return response()->json(['message' => 'Order transitioned to Paid successfully']);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 400);
            }
        }

        return response()->json(['message' => 'Webhook received']);
    }
}
