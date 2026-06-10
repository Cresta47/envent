<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;

class CarrierWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Typical webhook signature validation would go here

        $trackingId = $request->input('tracking_id');
        $status = $request->input('status');

        // Find the order that was shipped with this tracking id.
        // We'd probably query the order history to find the tracking id or add it to the orders table.
        // For now, let's assume we can query history to find the order by notes containing the tracking ID.
        // Alternatively, the webhook payload might contain our internal order ID. We'll assume it contains order_id.
        $orderId = $request->input('order_id');

        if (!$orderId) {
             return response()->json(['error' => 'Order ID missing'], 400);
        }

        $order = Order::findOrFail($orderId);

        if ($status === 'delivered' && $order->status === OrderStatus::SHIPPED) {
            $order->transitionToDelivered();
            return response()->json(['message' => 'Order marked as delivered'], 200);
        }

        return response()->json(['message' => 'Ignored'], 200);
    }
}
