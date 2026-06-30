<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use App\Models\InventoryLedger;
use App\Models\FulfillmentRecord;
use App\Notifications\LowInventoryAlert;
use Illuminate\Support\Facades\Notification;

class ShiftReservedInventory implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');

            foreach ($sortedItems as $item) {
                // Fetch inventory ledgers for this product to reserve against, with pessimistic locking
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

                        // Decoupled fulfillment splitting
                        FulfillmentRecord::create([
                            'order_item_id' => $item->id,
                            'warehouse_id' => $ledger->warehouse_id,
                            'quantity' => $reserveAmount,
                            'status' => 'pending',
                        ]);

                        $remainingToReserve -= $reserveAmount;

                        // Threshold Notification
                        $threshold = 10; // example threshold
                        if ($ledger->available_count < $threshold) {
                            // Dispatch notification
                            // Assuming we want to notify a configured slack channel or email, we can route it through a generic Notification facade or similar.
                            // For simplicity, we just dispatch the notification without specific routing here if not set, or route to an admin email.
                            Notification::route('slack', config('services.slack.notifications.channel'))
                                ->route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryAlert($ledger));
                        }
                    }
                }

                if ($remainingToReserve > 0) {
                    throw new \Exception("Insufficient inventory for product ID: {$item->product_id}");
                }
            }
        });
    }
}
