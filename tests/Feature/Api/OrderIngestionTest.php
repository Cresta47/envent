<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->customer = Customer::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
        $this->product = Product::create([
            'sku' => 'TEST-SKU-1',
            'name' => 'Test Product',
            'price' => 19.99,
        ]);
    }

    public function test_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_requires_idempotency_key()
    {
        $response = $this->actingAs($this->user)->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 1,
                    'price' => 19.99,
                ]
            ]
        ]);

        $response->assertStatus(400)
                 ->assertJsonPath('message', 'X-Idempotency-Key header is required');
    }

    public function test_validates_payload()
    {
        $response = $this->actingAs($this->user)->postJson('/api/orders', [], [
            'X-Idempotency-Key' => 'key-123'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['customer_id', 'items']);
    }

    public function test_successfully_ingests_order()
    {
        $response = $this->actingAs($this->user)->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                    'price' => 19.99,
                ]
            ]
        ], [
            'X-Idempotency-Key' => 'key-success-123'
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('message', 'Order created successfully')
                 ->assertJsonPath('order.customer_id', $this->customer->id)
                 ->assertJsonPath('order.idempotency_key', 'key-success-123')
                 ->assertJsonCount(1, 'order.items')
                 ->assertJsonPath('order.items.0.product_id', $this->product->id);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $this->customer->id,
            'idempotency_key' => 'key-success-123',
            'status' => 'pending'
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 19.99
        ]);
    }

    public function test_handles_idempotency()
    {
        $payload = [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 1,
                    'price' => 19.99,
                ]
            ]
        ];

        // First request
        $response1 = $this->actingAs($this->user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'key-duplicate-123'
        ]);

        $response1->assertStatus(201);
        $orderId = $response1->json('order.id');

        // Second request with same key
        $response2 = $this->actingAs($this->user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => 'key-duplicate-123'
        ]);

        $response2->assertStatus(200)
                  ->assertJsonPath('message', 'Order processed idempotently')
                  ->assertJsonPath('order.id', $orderId);

        // Ensure only one order was created
        $this->assertDatabaseCount('orders', 1);
    }
}
