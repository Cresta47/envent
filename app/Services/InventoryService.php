<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\LowInventoryAlert;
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

                        $remainingToReserve -= $reserveAmount;

                        if ($ledger->available_count < 5) {
                            // In a real application, we would send this to a specific "purchasing department"
                            // notifiable entity. For now, we will use a generic routing.
                            Notification::route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryAlert($ledger));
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
