<?php

namespace App\Logistics;

use Exception;

class CarrierConnectorFactory
{
    public static function make(string $carrier): CarrierInterface
    {
        return match ($carrier) {
            'easypost' => new EasyPostCarrier(),
            'fedex' => new FedExCarrier(),
            'ups' => new UPSCarrier(),
            default => throw new Exception("Unsupported carrier: {$carrier}"),
        };
    }
}
