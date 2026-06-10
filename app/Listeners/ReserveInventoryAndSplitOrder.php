<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\InventoryLedger;
use App\Models\FulfillmentRecord;
use App\Notifications\LowInventoryAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Exception;

class ReserveInventoryAndSplitOrder implements ShouldQueue
{
    /**
     * Handle the event.
     */
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');

            foreach ($sortedItems as $item) {
                // Use pessimistic locking, sorting by product_id to avoid deadlocks
                $ledgers = InventoryLedger::where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->get();

                $remainingToReserve = $item->quantity;

                foreach ($ledgers as $ledger) {
                    if ($remainingToReserve <= 0) {
                        break;
                    }

                    if ($ledger->available_count > 0) {
                        $reserveAmount = min($ledger->available_count, $remainingToReserve);

                        $ledger->available_count -= $reserveAmount;
                        $ledger->reserved_count += $reserveAmount;
                        $ledger->save();

                        // Dispatch Low Inventory Alert if threshold crossed (e.g., <= 5)
                        if ($ledger->available_count <= 5) {
                            // Using a hypothetical PurchasingDept user or a Route
                            Notification::route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryAlert($ledger));
                        }

                        // Create FulfillmentRecord for dynamic splitting based on localized warehouse
                        FulfillmentRecord::create([
                            'order_id' => $order->id,
                            'order_item_id' => $item->id,
                            'warehouse_id' => $ledger->warehouse_id,
                            'quantity' => $reserveAmount,
                            'status' => 'pending',
                        ]);

                        $remainingToReserve -= $reserveAmount;
                    }
                }

                if ($remainingToReserve > 0) {
                    throw new Exception("Insufficient inventory for product ID: {$item->product_id}");
                }
            }
        });
    }
}
