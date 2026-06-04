<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;

class OrderShippedTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_transition_to_shipped_without_tracking_id()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PROCESSING]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid carrier tracking ID is required to transition to Shipped.');

        $order->transitionToShipped('   ');
    }
}
