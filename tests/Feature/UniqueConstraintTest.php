<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;
use Illuminate\Database\UniqueConstraintViolationException;

class UniqueConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_unique_constraint()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING, 'idempotency_key' => 'key1']);

        $this->expectException(UniqueConstraintViolationException::class);
        Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING, 'idempotency_key' => 'key1']);
    }
}
