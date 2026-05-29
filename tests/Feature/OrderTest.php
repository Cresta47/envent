<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStateException;
use App\Events\OrderPaid;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_can_transition_through_states()
    {
        Event::fake([OrderPaid::class]);

        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $order->transitionToPaid();
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
        Event::assertDispatched(OrderPaid::class, function ($e) use ($order) {
            return $e->order->id === $order->id;
        });

        $order->transitionToProcessing();
        $this->assertEquals(OrderStatus::PROCESSING, $order->fresh()->status);

        $order->transitionToShipped('TRACKING123');
        $this->assertEquals(OrderStatus::SHIPPED, $order->fresh()->status);

        $order->transitionToDelivered();
        $this->assertEquals(OrderStatus::DELIVERED, $order->fresh()->status);

        // 1 for creation (boot method) + 4 transitions (paid, processing, shipped, delivered) = 5
        $this->assertEquals(5, $order->history()->count());
    }

    public function test_order_cannot_transition_invalid_state()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $this->expectException(InvalidStateException::class);
        $order->transitionToShipped('123');
    }

    public function test_create_order_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_create_order_requires_idempotency_key()
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', []);
        $response->assertStatus(400)->assertJson(['message' => 'X-Idempotency-Key header is required']);
    }

    public function test_create_order_successfully()
    {
        $user = \App\Models\User::factory()->create();
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $product = \App\Models\Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00
                ]
            ]
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Idempotency-Key', 'unique-key-123')
            ->postJson('/api/orders', $payload);

        $response->assertStatus(201)->assertJsonStructure(['id', 'status']);
        $this->assertDatabaseHas('orders', ['idempotency_key' => 'unique-key-123']);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_create_order_returns_existing_order_for_duplicate_idempotency_key()
    {
        $user = \App\Models\User::factory()->create();
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING,
            'idempotency_key' => 'duplicate-key'
        ]);

        $product = \App\Models\Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00
                ]
            ]
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Idempotency-Key', 'duplicate-key')
            ->postJson('/api/orders', $payload);

        $response->assertStatus(200)
            ->assertJson(['id' => $order->id, 'status' => $order->status->value]);
    }
}
