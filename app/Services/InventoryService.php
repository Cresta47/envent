<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use App\Models\FulfillmentRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\LowInventoryAlert;
use App\Exceptions\InsufficientStockException;

class InventoryService
{
    const LOW_INVENTORY_THRESHOLD = 10;

    public function reserveForOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');
            foreach ($sortedItems as $item) {
                // Find all inventory ledgers for this product to reserve against
                $ledgers = InventoryLedger::where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->get();

                $remainingToReserve = $item->quantity;

                // Validate if total available stock is enough to prevent partial reservations inside transaction
                $totalAvailable = $ledgers->sum('available_count');
                if ($totalAvailable < $remainingToReserve) {
                    throw new InsufficientStockException("Insufficient inventory for product ID: {$item->product_id}");
                }

                foreach ($ledgers as $ledger) {
                    if ($remainingToReserve <= 0) {
                        break;
                    }

                    if ($ledger->available_count > 0) {
                        $reserveAmount = min($ledger->available_count, $remainingToReserve);

                        $ledger->available_count -= $reserveAmount;
                        $ledger->reserved_count += $reserveAmount;
                        $ledger->save();

                        // Create Fulfillment Record to support dynamic order splitting
                        FulfillmentRecord::create([
                            'order_item_id' => $item->id,
                            'warehouse_id' => $ledger->warehouse_id,
                            'quantity' => $reserveAmount,
                        ]);

                        $remainingToReserve -= $reserveAmount;

                        // Check low inventory threshold
                        if ($ledger->available_count < self::LOW_INVENTORY_THRESHOLD) {
                            // Dispatch notification. Note: In a real system we'd use a specific notifiable entity like a Purchasing Department.
                            // For simplicity here, we'll route a generic notification.
                            Notification::route('mail', 'purchasing@example.com')
                                ->notify(new LowInventoryAlert($ledger));
                        }
                    }
                }
            }
        });
    }
}
