<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingests_valid_order_successfully()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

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

        $response = $this->postJson('/api/orders', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('message', 'Order created successfully');

        $this->assertDatabaseHas('orders', ['customer_id' => $customer->id]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_drops_duplicate_order_using_idempotency_key()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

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

        $idempotencyKey = 'unique-key-123';

        // First request
        $response1 = $this->postJson('/api/orders', $payload, ['X-Idempotency-Key' => $idempotencyKey]);
        $response1->assertStatus(201);

        // Second request with same idempotency key
        $response2 = $this->postJson('/api/orders', $payload, ['X-Idempotency-Key' => $idempotencyKey]);
        $response2->assertStatus(200)
                  ->assertJsonPath('message', 'Order already processed');

        $this->assertEquals(1, Order::count());
    }
}
