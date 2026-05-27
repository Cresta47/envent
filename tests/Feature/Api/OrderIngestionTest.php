<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;
use App\Enums\OrderStatus;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requires_authentication()
    {
        $response = $this->postJson('/api/orders', [], [
            'X-Idempotency-Key' => 'key123'
        ]);

        $response->assertStatus(401);
    }

    public function test_it_requires_idempotency_key()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/orders', []);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'X-Idempotency-Key header is required']);
    }

    public function test_it_creates_order_successfully()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'TEST1', 'name' => 'Test Product', 'price' => 15.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 15.00
                ]
            ]
        ];

        $response = $this->actingAs($user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-1'
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('message', 'Order created successfully')
                 ->assertJsonPath('order.customer_id', $customer->id)
                 ->assertJsonPath('order.status', OrderStatus::PENDING->value)
                 ->assertJsonCount(1, 'order.items');

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'idempotency_key' => 'unique-key-1',
            'status' => OrderStatus::PENDING->value
        ]);
    }

    public function test_it_handles_idempotency_correctly()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'TEST1', 'name' => 'Test Product', 'price' => 15.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 15.00
                ]
            ]
        ];

        // First request
        $response1 = $this->actingAs($user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-2'
        ]);

        $response1->assertStatus(201);

        // Second request with same key
        $response2 = $this->actingAs($user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'unique-key-2'
        ]);

        $response2->assertStatus(200)
                  ->assertJsonPath('message', 'Order already processed');

        $this->assertEquals($response1->json('order.id'), $response2->json('order.id'));

        // Ensure only one order was created
        $this->assertDatabaseCount('orders', 1);
    }
}
