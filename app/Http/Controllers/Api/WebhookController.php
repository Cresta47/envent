<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStateException;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        $orderId = $request->input('order_id');
        $status = $request->input('status');

        $order = Order::findOrFail($orderId);

        if ($status === 'paid') {
            try {
                $order->transitionToPaid();
                return response()->json(['message' => 'Order marked as paid']);
            } catch (InvalidStateException $e) {
                return response()->json(['error' => $e->getMessage()], 400);
            }
        }

        return response()->json(['message' => 'Ignored']);
    }

    public function shipping(Request $request)
    {
        $orderId = $request->input('order_id');
        $status = $request->input('status');
        $trackingId = $request->input('tracking_id');

        $order = Order::findOrFail($orderId);

        if ($status === 'shipped') {
            if (empty($trackingId)) {
                return response()->json(['error' => 'Tracking ID is required for shipped status'], 400);
            }

            try {
                $order->transitionToShipped($trackingId);
                return response()->json(['message' => 'Order marked as shipped']);
            } catch (InvalidStateException $e) {
                return response()->json(['error' => $e->getMessage()], 400);
            }
        } elseif ($status === 'delivered') {
            try {
                $order->transitionToDelivered();
                return response()->json(['message' => 'Order marked as delivered']);
            } catch (InvalidStateException $e) {
                return response()->json(['error' => $e->getMessage()], 400);
            }
        }

        return response()->json(['message' => 'Ignored']);
    }
}
