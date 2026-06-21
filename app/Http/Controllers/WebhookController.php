<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function payment(Request $request)
    {
        if (!$this->verifySignature($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $orderId = $request->input('order_id');
        $order = Order::find($orderId);

        if ($order) {
            try {
                $order->transitionToPaid(null, 'payment_webhook');
            } catch (\Exception $e) {
                Log::error('Payment webhook error: ' . $e->getMessage());
            }
        }

        return response()->json(['message' => 'Webhook received']);
    }

    public function shipping(Request $request)
    {
        if (!$this->verifySignature($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $orderId = $request->input('order_id');
        $trackingId = $request->input('tracking_id');
        $order = Order::find($orderId);

        if ($order && $trackingId) {
            try {
                // To safely transition to shipped, it needs to be in processing. We assume it is or handle state carefully
                // $order->transitionToShipped($trackingId, null, 'shipping_webhook');
                // The requirements say:
                // "Inbound Tracking Webhooks: Webhook reception layers decode shipping telemetry updates, escalating systemic status designations through to Delivered automatically."

                // If the webhook says delivered
                if ($request->input('status') === 'delivered') {
                    $order->transitionToDelivered(null, 'shipping_webhook');
                } else {
                    $order->transitionToShipped($trackingId, null, 'shipping_webhook');
                }
            } catch (\Exception $e) {
                Log::error('Shipping webhook error: ' . $e->getMessage());
            }
        }

        return response()->json(['message' => 'Webhook received']);
    }

    private function verifySignature(Request $request)
    {
        $signature = $request->header('X-Webhook-Signature');
        $secret = config('services.webhook.secret');

        if (empty($signature) || empty($secret)) {
            return false;
        }

        return hash_equals($signature, hash_hmac('sha256', $request->getContent(), $secret));
    }
}
