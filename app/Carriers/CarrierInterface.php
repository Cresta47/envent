<?php

namespace App\Carriers;

use App\Models\Order;

interface CarrierInterface
{
    public function acquireLabel(Order $order, array $dimensions): string;
    public function calculateRate(array $dimensions, float $weight): float;
}
