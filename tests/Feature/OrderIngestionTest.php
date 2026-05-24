<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;
use App\Models\User;
use App\Enums\OrderStatus;
use Laravel\Sanctum\Sanctum;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_order_successfully()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['name' => 'Widget', 'sku' => 'WIDGET-123', 'price' => 10.00]);
        $idempotencyKey = 'some-unique-key-123';

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00,
                ],
            ]
        ], ['X-Idempotency-Key' => $idempotencyKey]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id', 'customer_id', 'status', 'idempotency_key', 'items' => [
                '*' => ['id', 'order_id', 'product_id', 'quantity', 'price']
            ]
        ]);

        $this->assertEquals(OrderStatus::PENDING->value, $response->json('status'));
        $this->assertEquals($idempotencyKey, $response->json('idempotency_key'));

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    public function test_it_requires_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(400);
        $response->assertJson(['message' => 'Missing X-Idempotency-Key header']);
    }

    public function test_it_returns_existing_order_for_duplicate_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['name' => 'Widget', 'sku' => 'WIDGET-123', 'price' => 10.00]);
        $idempotencyKey = 'duplicate-key-456';

        // First request creates it
        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 10.00]
            ]
        ], ['X-Idempotency-Key' => $idempotencyKey])->assertStatus(201);

        // Second request returns existing
        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 10.00]
            ]
        ], ['X-Idempotency-Key' => $idempotencyKey]);

        $response->assertStatus(200);
        $this->assertEquals($idempotencyKey, $response->json('idempotency_key'));

        $this->assertEquals(1, Order::where('idempotency_key', $idempotencyKey)->count());
    }

    public function test_it_requires_authentication()
    {
        $response = $this->postJson('/api/orders', [], ['X-Idempotency-Key' => 'some-key']);
        $response->assertStatus(401);
    }
}
