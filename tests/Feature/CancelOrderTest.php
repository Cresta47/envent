<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Jobs\ProcessRefund;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_order_dispatches_refund_job()
    {
        Queue::fake();

        Sanctum::actingAs(User::factory()->create(), ['*']);

        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $response = $this->postJson("/api/orders/{$order->id}/cancel", [
            'reason' => 'Customer requested'
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::CANCELLED, $order->fresh()->status);

        $orderHistory = $order->history()->latest()->first();
        $this->assertStringContainsString('Customer requested', $orderHistory->notes);

        Queue::assertPushed(ProcessRefund::class, function ($job) use ($order) {
            return $job->order->id === $order->id;
        });
    }
}
