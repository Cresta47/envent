<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_webhook_transitions_order_to_paid()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $response = $this->postJson('/api/webhooks/payment', [
            'order_id' => $order->id,
            'status' => 'succeeded',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
    }

    public function test_shipping_webhook_transitions_order_to_shipped()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PROCESSING]);

        $response = $this->postJson('/api/webhooks/shipping', [
            'order_id' => $order->id,
            'status' => 'in_transit',
            'tracking_number' => 'TRACK123',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::SHIPPED, $order->fresh()->status);

        $orderHistory = $order->history()->latest()->first();
        $this->assertStringContainsString('TRACK123', $orderHistory->notes);
    }
}
