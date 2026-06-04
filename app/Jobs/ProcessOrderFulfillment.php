<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Models\Order;
use App\Services\InventoryService;

class ProcessOrderFulfillment implements ShouldQueue
{
    use Queueable;

    public Order $order;

    /**
     * Create a new job instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     */
    public function handle(InventoryService $service): void
    {
        $allocations = $service->reserveForOrder($this->order);

        foreach ($allocations as $warehouseId => $items) {
            $fulfillment = \App\Models\Fulfillment::create([
                'order_id' => $this->order->id,
                'warehouse_id' => $warehouseId,
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                \App\Models\FulfillmentItem::create([
                    'fulfillment_id' => $fulfillment->id,
                    'order_item_id' => $item['order_item_id'],
                    'quantity' => $item['quantity'],
                ]);
            }
        }
    }
}
