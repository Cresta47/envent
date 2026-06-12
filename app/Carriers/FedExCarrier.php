<?php

namespace App\Carriers;

class FedExCarrier implements CarrierInterface
{
    public function createLabel(array $packageData): string
    {
        // Integration with FedEx goes here
        return 'TRACKING_FEDEX_123';
    }
}
