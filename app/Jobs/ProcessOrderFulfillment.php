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
        $service->reserveForOrder($this->order);
    }
}
