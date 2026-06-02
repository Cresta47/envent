<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_requires_idempotency_key()
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(400)
                 ->assertJsonValidationErrors(['x-idempotency-key'] ?? ['message' => 'Idempotency key required']);
    }

    public function test_creates_order_successfully()
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::create(['name' => 'Test', 'email' => 'test@example.com']);
        $product = Product::create(['name' => 'Item', 'price' => 10.0, 'sku' => 'ITEM-001']);

        $response = $this->withHeader('X-Idempotency-Key', 'key-123')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 10.0]
            ]
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'idempotency_key' => 'key-123',
            'customer_id' => $customer->id
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2
        ]);
    }

    public function test_handles_duplicate_idempotency_key_safely()
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::create(['name' => 'Test', 'email' => 'test@example.com']);
        $product = Product::create(['name' => 'Item', 'price' => 10.0, 'sku' => 'ITEM-001']);

        Order::create([
            'customer_id' => $customer->id,
            'status' => \App\Enums\OrderStatus::PENDING,
            'idempotency_key' => 'key-123'
        ]);

        $response = $this->withHeader('X-Idempotency-Key', 'key-123')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 10.0]
            ]
        ]);

        // Depending on implementation, might return 200 or 201, and drop duplicate.
        $response->assertSuccessful();
        $this->assertEquals(1, Order::where('idempotency_key', 'key-123')->count());
    }
}
