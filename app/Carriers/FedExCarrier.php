<?php

namespace App\Carriers;

class FedExCarrier implements CarrierInterface
{
    public function createLabel(array $dimensions, float $weight): string
    {
        // Integration code here
        return 'FDX-' . uniqid();
    }
}