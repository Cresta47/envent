<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStateException;
use App\Events\OrderPaid;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_can_transition_through_states()
    {
        Event::fake([OrderPaid::class]);

        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $order->transitionToPaid();
        $this->assertEquals(OrderStatus::PAID, $order->fresh()->status);
        Event::assertDispatched(OrderPaid::class, function ($e) use ($order) {
            return $e->order->id === $order->id;
        });

        $order->transitionToProcessing();
        $this->assertEquals(OrderStatus::PROCESSING, $order->fresh()->status);

        $order->transitionToShipped('TRACKING123');
        $this->assertEquals(OrderStatus::SHIPPED, $order->fresh()->status);

        $order->transitionToDelivered();
        $this->assertEquals(OrderStatus::DELIVERED, $order->fresh()->status);

        $this->assertEquals(4, $order->history()->count());
    }

    public function test_order_cannot_transition_invalid_state()
    {
        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $this->expectException(InvalidStateException::class);
        $order->transitionToShipped('123');
    }
}
