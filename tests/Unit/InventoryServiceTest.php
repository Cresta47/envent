<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\InventoryLedger;
use App\Services\InventoryService;
use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reserves_inventory_successfully()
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

        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00
        ]);

        $service = new InventoryService();
        $service->reserveForOrder($order);

        $ledger->refresh();

        $this->assertEquals(8, $ledger->available_count);
        $this->assertEquals(2, $ledger->reserved_count);
    }

    public function test_it_throws_exception_if_insufficient_inventory()
    {
        $customer = Customer::create(['name' => 'John', 'email' => 'john@test.com']);
        $product = Product::create(['sku' => 'SKU123', 'name' => 'Widget', 'price' => 10.00]);
        $warehouse = Warehouse::create(['name' => 'Main', 'location' => 'NY']);

        $ledger = InventoryLedger::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'sku' => $product->sku,
            'available_count' => 1,
            'reserved_count' => 0,
        ]);

        $order = Order::create(['customer_id' => $customer->id, 'status' => OrderStatus::PENDING]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00
        ]);

        $service = new InventoryService();

        $this->expectException(InsufficientStockException::class);
        $this->expectExceptionMessage("Insufficient inventory for product ID: {$product->id}");

        $service->reserveForOrder($order);
    }
}
