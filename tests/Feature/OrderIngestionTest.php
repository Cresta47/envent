<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_order_and_handles_idempotency()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);

        $idempotencyKey = Str::uuid()->toString();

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

        // First Request
        $response = $this->actingAs($user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => $idempotencyKey
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'idempotency_key' => $idempotencyKey,
        ]);

        // Duplicate Request (Idempotency)
        $duplicateResponse = $this->actingAs($user)->postJson('/api/orders', $payload, [
            'X-Idempotency-Key' => $idempotencyKey
        ]);

        $duplicateResponse->assertStatus(200);
        $this->assertEquals($response->json('id'), $duplicateResponse->json('id'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_requires_auth()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }
}
