<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_it_requires_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/orders', []);

        $response->assertStatus(400)
                 ->assertJson(['message' => 'Missing X-Idempotency-Key header']);
    }

    public function test_it_creates_an_order_successfully()
    {
        Sanctum::actingAs(User::factory()->create());

        $customer = Customer::create(['name' => 'Alice', 'email' => 'alice@test.com']);
        $product = Product::create(['sku' => 'TEST-01', 'name' => 'Test Product', 'price' => 50.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 50.00,
                ]
            ]
        ];

        $response = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-123'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING,
            'idempotency_key' => 'unique-key-123'
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 50.00,
        ]);
    }

    public function test_it_drops_duplicate_requests_with_same_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create());

        $customer = Customer::create(['name' => 'Bob', 'email' => 'bob@test.com']);
        $product = Product::create(['sku' => 'TEST-02', 'name' => 'Test Product 2', 'price' => 25.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 25.00,
                ]
            ]
        ];

        // First request
        $response1 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'duplicate-key'
        ]);
        $response1->assertStatus(201);

        // Second request with same key
        $response2 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'duplicate-key'
        ]);

        $response2->assertStatus(200); // 200 OK for successful existing resource return

        // Assert only one order was created
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
    }
}
