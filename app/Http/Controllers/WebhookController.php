<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $order = Order::findOrFail($request->input('order_id'));
        $order->transitionToPaid();

        return response()->json(['message' => 'Payment processed successfully']);
    }

    public function shipping(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            // Add other validations if necessary, but we can assume order_id for now.
        ]);

        $order = Order::findOrFail($request->input('order_id'));
        $order->transitionToDelivered();

        return response()->json(['message' => 'Shipping processed successfully']);
    }
}
