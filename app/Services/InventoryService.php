<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    public function reserveForOrder(Order $order): array
    {
        return DB::transaction(function () use ($order) {
            $allocations = [];
            $sortedItems = $order->items->sortBy('product_id');
            foreach ($sortedItems as $item) {
                // Find all inventory ledgers for this product to reserve against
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

                        $remainingToReserve -= $reserveAmount;

                        $allocations[$ledger->warehouse_id][] = [
                            'order_item_id' => $item->id,
                            'quantity' => $reserveAmount
                        ];

                        // Threshold Notification check
                        if ($ledger->available_count < 10) { // e.g., low margin threshold is 10
                            // In a real system, you'd dispatch this to a specific User or Notification route
                            \Illuminate\Support\Facades\Notification::route('mail', 'purchasing@example.com')
                                ->notify(new \App\Notifications\LowInventoryAlert($ledger));
                        }
                    }
                }

                if ($remainingToReserve > 0) {
                    throw new Exception("Insufficient inventory for product ID: {$item->product_id}");
                }
            }

            return $allocations;
        });
    }
}
