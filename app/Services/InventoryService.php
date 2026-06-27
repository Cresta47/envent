<?php

namespace App\Services;

use App\Models\Order;
use App\Models\InventoryLedger;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    public function reserveForOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $sortedItems = $order->items->sortBy('product_id');
            foreach ($sortedItems as $item) {
                $ledgers = InventoryLedger::where('product_id', $item->product_id)
                    ->where('available_count', '>', 0)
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

                        \App\Models\FulfillmentRecord::create([
                            'order_item_id' => $item->id,
                            'warehouse_id' => $ledger->warehouse_id,
                            'quantity' => $reserveAmount,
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
