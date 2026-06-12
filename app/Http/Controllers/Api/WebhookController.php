<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;

class WebhookController extends Controller
{
    public function handlePayment(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|string', // e.g., 'succeeded'
        ]);

        if ($validated['status'] === 'succeeded') {
            $order = Order::findOrFail($validated['order_id']);
            if ($order->status === OrderStatus::PENDING) {
                $order->transitionToPaid();
            }
        }

        return response()->json(['message' => 'Payment webhook processed']);
    }

    public function handleShipping(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|string', // e.g., 'in_transit', 'delivered'
            'tracking_number' => 'required_if:status,in_transit|string',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        if ($validated['status'] === 'in_transit') {
            if ($order->status === OrderStatus::PROCESSING) {
                // Ensure a tracking number is provided for shipped status according to PRD
                $order->transitionToShipped($validated['tracking_number']);
            }
        } elseif ($validated['status'] === 'delivered') {
            if ($order->status === OrderStatus::SHIPPED) {
                $order->transitionToDelivered();
            }
        }

        return response()->json(['message' => 'Shipping webhook processed']);
    }
}
