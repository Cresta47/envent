<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\InventoryLedger;
use App\Models\Order;
use App\Enums\OrderStatus;

class ApiOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $this->product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);
        $this->warehouse = Warehouse::create(['name' => 'Main', 'location' => 'NY']);

        InventoryLedger::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'sku' => $this->product->sku,
            'available_count' => 10,
            'reserved_count' => 0,
        ]);
    }

    public function test_order_creation_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_order_creation_requires_idempotency_key()
    {
        $response = $this->actingAs($this->user)->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2]
            ]
        ]);

        $response->assertStatus(400);
        $response->assertJson(['error' => 'X-Idempotency-Key header is required']);
    }

    public function test_successful_order_creation()
    {
        $payload = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2]
            ]
        ];

        $response = $this->actingAs($this->user)
            ->withHeader('X-Idempotency-Key', 'unique-key-123')
            ->postJson('/api/orders', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => 'unique-key-123',
        ]);

        $this->assertDatabaseHas('inventory_ledgers', [
            'product_id' => $this->product->id,
            'available_count' => 8,
            'reserved_count' => 2,
        ]);
    }

    public function test_idempotent_order_creation()
    {
        $payload = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2]
            ]
        ];

        // First request
        $response1 = $this->actingAs($this->user)
            ->withHeader('X-Idempotency-Key', 'unique-key-123')
            ->postJson('/api/orders', $payload);

        $response1->assertStatus(201);

        // Second request with same idempotency key
        $response2 = $this->actingAs($this->user)
            ->withHeader('X-Idempotency-Key', 'unique-key-123')
            ->postJson('/api/orders', $payload);

        $response2->assertStatus(200);

        $this->assertEquals($response1->json('id'), $response2->json('id'));

        // Ensure only one order was created
        $this->assertEquals(1, Order::count());
    }
}
