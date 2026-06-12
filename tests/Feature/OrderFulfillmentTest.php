<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Warehouse;
use App\Models\InventoryLedger;
use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Jobs\ProcessOrderFulfillment;

class OrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_paid_event_dispatches_fulfillment_job()
    {
        Queue::fake();

        $customer = Customer::create(['name' => 'John Doe', 'email' => 'john@example.com']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);

        $order->transitionToPaid();

        Queue::assertPushed(ProcessOrderFulfillment::class, function ($job) use ($order) {
            return $job->order->id === $order->id;
        });
    }

    public function test_fulfillment_job_reserves_inventory()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);
        $warehouse = Warehouse::create(['name' => 'Main', 'location' => 'NY']);

        $ledger = InventoryLedger::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'sku' => $product->sku,
            'available_count' => 10,
            'reserved_count' => 0,
        ]);

        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PAID]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00
        ]);

        $job = new ProcessOrderFulfillment($order);
        app()->call([$job, 'handle']);

        $ledger->refresh();

        $this->assertEquals(8, $ledger->available_count);
        $this->assertEquals(2, $ledger->reserved_count);

        $this->assertDatabaseHas('fulfillment_records', [
            'warehouse_id' => $warehouse->id,
            'quantity' => 2,
        ]);
    }
}
