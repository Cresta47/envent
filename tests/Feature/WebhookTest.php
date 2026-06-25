<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Customer;
use App\Models\Order;
use App\Enums\OrderStatus;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_webhook_valid_signature()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $secret = 'test_secret';
        config(['services.webhook.secret' => $secret]);

        $response = $this->postJson('/api/webhooks/payment', [
            'order_id' => $order->id,
        ], [
            'X-Webhook-Signature' => $secret,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
    }

    public function test_payment_webhook_invalid_signature()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        config(['services.webhook.secret' => 'test_secret']);

        $response = $this->postJson('/api/webhooks/payment', [
            'order_id' => $order->id,
        ], [
            'X-Webhook-Signature' => 'wrong_secret',
        ]);

        $response->assertStatus(401);
        $this->assertEquals(OrderStatus::PENDING, $order->fresh()->status);
    }
}
