<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;
use App\Enums\OrderStatus;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Str;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_order_creation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU-123', 'name' => 'Test Product', 'price' => 10.00]);

        $idempotencyKey = Str::uuid()->toString();

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00,
                ],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id',
            'customer_id',
            'status',
            'idempotency_key',
            'items' => [
                '*' => [
                    'id',
                    'order_id',
                    'product_id',
                    'quantity',
                    'price',
                ],
            ],
        ]);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => $idempotencyKey,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00,
        ]);

        $order = Order::where('idempotency_key', $idempotencyKey)->first();
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'status' => OrderStatus::PENDING->value,
        ]);
    }

    public function test_idempotency_prevents_duplicates(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $customer = Customer::create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $product = Product::create(['sku' => 'SKU-456', 'name' => 'Another Product', 'price' => 20.00]);

        $idempotencyKey = Str::uuid()->toString();

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 20.00,
                ],
            ],
        ];

        // First request should succeed
        $response1 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(201);
        $orderId = $response1->json('id');

        // Second request with same idempotency key should return the existing order
        $response2 = $this->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => $idempotencyKey,
        ]);

        // Depending on exact implementation details (e.g., returning 200 or 201 on idempotency hit)
        // We implemented it to return 200/201 if the order already exists.
        $this->assertTrue(in_array($response2->status(), [200, 201]));
        $this->assertEquals($orderId, $response2->json('id'));

        // Verify only one order was created in the DB
        $this->assertEquals(1, Order::where('idempotency_key', $idempotencyKey)->count());
    }

    public function test_order_creation_requires_authentication(): void
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }
}
