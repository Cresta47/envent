<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use App\Models\FulfillmentRecord;
use App\Notifications\LowInventoryAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Exception;

class InventoryService
{
    public function reserveForOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');
            foreach ($sortedItems as $item) {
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

                        // Dispatch Low Inventory Alert if necessary (threshold = 10)
                        if ($ledger->available_count < 10) {
                            // In a real app we might notify purchasing dept, here we can use a dummy route or system config
                            Notification::route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryAlert($item->product, $ledger->available_count));
                        }

                        $remainingToReserve -= $reserveAmount;

                        // Create FulfillmentRecord for the specific warehouse if it doesn't exist
                        $fulfillmentRecord = FulfillmentRecord::firstOrCreate(
                            ['order_id' => $order->id, 'warehouse_id' => $ledger->warehouse_id],
                            ['status' => 'pending']
                        );

                        // If the item quantity is fully fulfilled from this ledger, just associate it
                        if ($item->quantity == $reserveAmount) {
                            $item->fulfillment_record_id = $fulfillmentRecord->id;
                            $item->save();
                        } else {
                            // Otherwise, split the order item
                            // Update current item quantity
                            $item->quantity -= $reserveAmount;
                            $item->save();

                            // Create a new order item for this fulfillment record
                            $order->items()->create([
                                'product_id' => $item->product_id,
                                'quantity' => $reserveAmount,
                                'price' => $item->price,
                                'fulfillment_record_id' => $fulfillmentRecord->id,
                            ]);
                        }
                    }
                }

                if ($remainingToReserve > 0) {
                    throw new Exception("Insufficient inventory for product ID: {$item->product_id}");
                }
            }
        });
    }
}
