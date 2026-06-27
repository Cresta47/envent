<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.webhook.secret', 'test-secret');
    }

    public function test_payment_webhook_transitions_to_paid()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $response = $this->postJson('/api/webhooks/payment', [
            'order_id' => $order->id,
            'status' => 'success',
        ], [
            'X-Webhook-Signature' => 'test-secret',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
    }

    public function test_shipping_webhook_transitions_to_shipped()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PROCESSING]);

        $response = $this->postJson('/api/webhooks/shipping', [
            'order_id' => $order->id,
            'tracking_id' => 'TRACK123',
        ], [
            'X-Webhook-Signature' => 'test-secret',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::SHIPPED, $order->fresh()->status);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'status' => OrderStatus::SHIPPED->value,
            'notes' => 'Order shipped with tracking ID: TRACK123'
        ]);
    }

    public function test_webhook_fails_with_invalid_signature()
    {
        $response = $this->postJson('/api/webhooks/payment', [], [
            'X-Webhook-Signature' => 'invalid-secret',
        ]);

        $response->assertStatus(401);
    }
}
