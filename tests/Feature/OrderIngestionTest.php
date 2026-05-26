<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_auth()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_requires_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(400)->assertJson(['error' => 'X-Idempotency-Key header is required']);
    }

    public function test_creates_order_successfully()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'John', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Item', 'price' => 10.00]);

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

        $response = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-1'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'idempotency_key' => 'unique-key-1',
            'customer_id' => $customer->id,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2
        ]);
    }

    public function test_handles_idempotency_safely()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'John', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Item', 'price' => 10.00]);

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

        // First request
        $response1 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-2'
        ]);
        $response1->assertStatus(201);

        // Second duplicate request
        $response2 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-2'
        ]);

        // Ensure idempotency key drops duplicate insertion, returns 200 with existing object
        $response2->assertStatus(200);
        $this->assertEquals($response1->json('id'), $response2->json('id'));
        $this->assertEquals(1, Order::where('idempotency_key', 'unique-key-2')->count());
    }
}
