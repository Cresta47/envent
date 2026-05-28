<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_order_successfully()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com']);
        $product = Product::create(['sku' => 'TEST_SKU', 'name' => 'Test Product', 'price' => 15.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 15.00,
                ]
            ]
        ];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-123'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'idempotency_key' => 'unique-key-123',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 15.00,
        ]);
    }

    public function test_it_returns_existing_order_with_same_idempotency_key()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com']);
        $product = Product::create(['sku' => 'TEST_SKU', 'name' => 'Test Product', 'price' => 15.00]);

        // Create an existing order with the same key
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => \App\Enums\OrderStatus::PENDING,
            'idempotency_key' => 'unique-key-456'
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 15.00,
                ]
            ]
        ];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-456'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('id', $order->id);
    }

    public function test_it_requires_idempotency_key()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com']);

        $payload = [
            'customer_id' => $customer->id,
            'items' => []
        ];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', $payload);

        $response->assertStatus(400);
        $response->assertJson(['error' => 'X-Idempotency-Key header is required']);
    }
}
