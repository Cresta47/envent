<?php

namespace App\Carriers;

use Exception;

class CarrierFactory
{
    public static function create(string $type): CarrierInterface
    {
        switch ($type) {
            case 'easypost':
                // return new EasyPostCarrier();
                throw new Exception("EasyPost Carrier not yet implemented");
            case 'fedex':
                // return new FedExCarrier();
                throw new Exception("FedEx Carrier not yet implemented");
            case 'ups':
                // return new UPSCarrier();
                throw new Exception("UPS Carrier not yet implemented");
            default:
                throw new Exception("Unsupported carrier: {$type}");
        }
    }
}
