<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Support\Str;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_idempotency_key_header()
    {
        $response = $this->postJson('/api/orders', []);

        $response->assertStatus(400)
                 ->assertJson([
                     'error' => 'X-Idempotency-Key header is required.'
                 ]);
    }

    public function test_creates_order_successfully()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00,
                ]
            ]
        ];

        $idempotencyKey = Str::uuid()->toString();

        $response = $this->withHeaders([
            'X-Idempotency-Key' => $idempotencyKey,
        ])->postJson('/api/orders', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'order' => [
                         'id',
                         'customer_id',
                         'status',
                         'idempotency_key',
                         'items' => [
                             '*' => [
                                 'id',
                                 'product_id',
                                 'quantity',
                                 'price'
                             ]
                         ]
                     ]
                 ]);

        $this->assertDatabaseHas('orders', [
            'idempotency_key' => $idempotencyKey,
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
        ]);

        $order = Order::where('idempotency_key', $idempotencyKey)->first();

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00,
        ]);
    }

    public function test_returns_existing_order_for_duplicate_idempotency_key()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 10.00,
                ]
            ]
        ];

        $idempotencyKey = Str::uuid()->toString();

        // First request
        $response1 = $this->withHeaders([
            'X-Idempotency-Key' => $idempotencyKey,
        ])->postJson('/api/orders', $payload);

        $response1->assertStatus(201);
        $orderId = $response1->json('order.id');

        // Second request with same idempotency key
        $response2 = $this->withHeaders([
            'X-Idempotency-Key' => $idempotencyKey,
        ])->postJson('/api/orders', $payload);

        $response2->assertStatus(200)
                 ->assertJson([
                     'message' => 'Order previously processed.',
                     'order' => [
                         'id' => $orderId
                     ]
                 ]);

        // Verify only one order exists
        $this->assertCount(1, Order::where('idempotency_key', $idempotencyKey)->get());
    }
}