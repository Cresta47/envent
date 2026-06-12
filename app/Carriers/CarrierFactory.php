<?php

namespace App\Carriers;

use Exception;

class CarrierFactory
{
    public static function make(string $carrierName): CarrierInterface
    {
        return match ($carrierName) {
            'fedex' => new FedExCarrier(),
            default => throw new Exception("Carrier not supported: {$carrierName}"),
        };
    }
}
