<?php

namespace App\Carriers;

use InvalidArgumentException;

class CarrierFactory
{
    public static function make(string $carrier): CarrierInterface
    {
        return match ($carrier) {
            'fedex' => new FedExCarrier(),
            'ups' => new UPSCarrier(),
            'easypost' => new EasyPostCarrier(),
            default => throw new InvalidArgumentException("Unsupported carrier: {$carrier}"),
        };
    }
}
