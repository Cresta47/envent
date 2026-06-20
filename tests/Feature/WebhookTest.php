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

    protected function setUp(): void
    {
        parent::setUp();
        putenv('WEBHOOK_SECRET=test-secret');

        $this->customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
    }

    private function generateSignature($payload)
    {
        return hash_hmac('sha256', json_encode($payload), env('WEBHOOK_SECRET'));
    }

    public function test_payment_webhook_validates_signature()
    {
        $response = $this->postJson('/api/webhooks/payment', [
            'order_id' => 1,
            'status' => 'success'
        ]);

        $response->assertStatus(401);
        $response->assertJson(['error' => 'Invalid signature']);
    }

    public function test_payment_webhook_transitions_order_to_paid()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::PENDING,
        ]);

        $payload = [
            'order_id' => $order->id,
            'status' => 'success'
        ];

        $signature = $this->generateSignature($payload);

        $response = $this->withHeader('X-Webhook-Signature', $signature)
            ->postJson('/api/webhooks/payment', $payload);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
    }

    public function test_shipping_webhook_transitions_order_to_shipped()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::PROCESSING, // Needs to be processing to transition to shipped
        ]);

        $payload = [
            'order_id' => $order->id,
            'tracking_id' => 'TRK-12345'
        ];

        $signature = $this->generateSignature($payload);

        $response = $this->withHeader('X-Webhook-Signature', $signature)
            ->postJson('/api/webhooks/shipping', $payload);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::SHIPPED, $order->fresh()->status);
    }
}
