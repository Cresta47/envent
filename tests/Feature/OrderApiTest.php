<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Order;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_order()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'John', 'email' => 'john@example.com']);

        $response = $this->actingAs($user)->postJson('/api/orders', [
            'customer_id' => $customer->id,
        ], [
            'X-Idempotency-Key' => 'idemp-123'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'idempotency_key' => 'idemp-123'
        ]);
    }

    public function test_duplicate_request_returns_existing_order()
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'John', 'email' => 'john@example.com']);
        Order::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'idempotency_key' => 'idemp-456'
        ]);

        $response = $this->actingAs($user)->postJson('/api/orders', [
            'customer_id' => $customer->id,
        ], [
            'X-Idempotency-Key' => 'idemp-456'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseCount('orders', 1);
    }
}
