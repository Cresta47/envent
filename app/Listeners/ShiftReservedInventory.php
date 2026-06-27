<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Services\InventoryService;

class ShiftReservedInventory implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function handle(OrderPaid $event): void
    {
        $this->inventoryService->reserveForOrder($event->order);

        // Dispatch fulfillment job for each warehouse split
        foreach ($event->order->items as $item) {
            $fulfillments = \App\Models\FulfillmentRecord::where('order_item_id', $item->id)->get();
            foreach ($fulfillments as $record) {
                // Background job for each fulfillment would go here, simulating with a log or stub
            }
        }
    }
}
