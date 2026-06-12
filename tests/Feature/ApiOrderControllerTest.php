<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;
use App\Enums\OrderStatus;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class ApiOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $response = $this->postJson('/api/orders', []);

        $response->assertStatus(400);
        $response->assertJson(['error' => 'X-Idempotency-Key header is required']);
    }

    public function test_api_creates_order_successfully()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['sku' => 'TESTSKU', 'name' => 'Test Product', 'price' => 10.00]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00
                ]
            ]
        ], [
            'X-Idempotency-Key' => 'unique_key_123'
        ]);

        $response->assertStatus(201);
        $response->assertJson(['message' => 'Order created successfully']);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => 'unique_key_123'
        ]);

        $this->assertDatabaseHas('order_histories', [
            'status' => OrderStatus::PENDING->value,
            'notes' => 'Order created via API'
        ]);
    }

    public function test_api_handles_idempotent_requests()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['sku' => 'TESTSKU', 'name' => 'Test Product', 'price' => 10.00]);

        // First request
        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00
                ]
            ]
        ], [
            'X-Idempotency-Key' => 'unique_key_123'
        ])->assertStatus(201);

        // Second identical request
        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00
                ]
            ]
        ], [
            'X-Idempotency-Key' => 'unique_key_123'
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Order already processed idempotently']);

        $this->assertEquals(1, Order::where('idempotency_key', 'unique_key_123')->count());
    }
}
