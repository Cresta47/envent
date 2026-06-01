<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Order;
use App\Enums\OrderStatus;
use Laravel\Sanctum\Sanctum;

class OrderIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_ingestion_requires_authentication()
    {
        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(401);
    }

    public function test_order_ingestion_requires_idempotency_key()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/orders', []);
        $response->assertStatus(400)
                 ->assertJson(['message' => 'X-Idempotency-Key header is required']);
    }

    public function test_order_ingestion_creates_order_successfully()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $customer = Customer::create(['name' => 'Alice', 'email' => 'alice@example.com']);
        $idempotencyKey = 'unique-key-123';

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
        ], [
            'X-Idempotency-Key' => $idempotencyKey
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    public function test_order_ingestion_handles_duplicate_requests_idempotently()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $customer = Customer::create(['name' => 'Bob', 'email' => 'bob@example.com']);
        $idempotencyKey = 'duplicate-key-456';

        // Create the initial order
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::PENDING,
            'idempotency_key' => $idempotencyKey,
        ]);

        // Send a duplicate request with the same idempotency key
        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
        ], [
            'X-Idempotency-Key' => $idempotencyKey
        ]);

        // Should return 200 OK and the existing order data
        $response->assertStatus(200);
        $response->assertJsonPath('id', $order->id);

        // Ensure no duplicate was created
        $this->assertDatabaseCount('orders', 1);
    }
}
