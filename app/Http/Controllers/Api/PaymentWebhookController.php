<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Enums\OrderStatus;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Example validation, signature checks, etc. would go here based on the gateway

        $orderId = $request->input('order_id');
        $status = $request->input('status');

        $order = Order::findOrFail($orderId);

        if ($status === 'paid' && $order->status === OrderStatus::PENDING) {
            $order->transitionToPaid();
            return response()->json(['message' => 'Order marked as paid'], 200);
        }

        return response()->json(['message' => 'Ignored'], 200);
    }
}
