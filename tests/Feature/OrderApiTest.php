<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_ingestion_requires_auth()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_order_ingestion_requires_idempotency_key()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', []);
        $response->assertStatus(400); // Bad Request because of missing idempotency key
        $response->assertJson(['error' => 'Missing X-Idempotency-Key header']);
    }

    public function test_successful_order_ingestion()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['name' => 'Widget', 'sku' => 'WIDGET-1', 'price' => 19.99]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 19.99,
                ]
            ]
        ];

        $response = $this->actingAs($user, 'sanctum')->withHeaders([
            'X-Idempotency-Key' => 'unique-key-123',
        ])->postJson('/api/orders', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'idempotency_key' => 'unique-key-123',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 19.99,
        ]);
    }

    public function test_duplicate_order_ingestion_with_same_idempotency_key_returns_existing()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['name' => 'Widget', 'sku' => 'WIDGET-1', 'price' => 19.99]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 19.99,
                ]
            ]
        ];

        // First request should succeed and create the order
        $response1 = $this->actingAs($user, 'sanctum')->withHeaders([
            'X-Idempotency-Key' => 'duplicate-key-456',
        ])->postJson('/api/orders', $payload);

        $response1->assertStatus(201);
        $orderId = $response1->json('id');

        // Second request with the same idempotency key should return the existing order
        $response2 = $this->actingAs($user, 'sanctum')->withHeaders([
            'X-Idempotency-Key' => 'duplicate-key-456',
        ])->postJson('/api/orders', $payload);

        $response2->assertStatus(200);
        $this->assertEquals($orderId, $response2->json('id'));
        $this->assertCount(1, Order::where('idempotency_key', 'duplicate-key-456')->get());
    }
}
