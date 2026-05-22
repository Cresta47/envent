<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\LowInventoryNotification;
use Exception;

class InventoryService
{
    public function reserveForOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');
            foreach ($sortedItems as $item) {
                // Find all inventory ledgers for this product to reserve against
                // For simplicity, we just lock the ledger entries for this product
                // In a real multi-warehouse scenario, we'd pick a specific warehouse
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

                        // Check low inventory threshold (e.g., < 10)
                        if ($ledger->getOriginal('available_count') >= 10 && $ledger->available_count < 10) {
                            // Route to a generic email for purchasing department
                            Notification::route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryNotification($ledger));
                        }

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
