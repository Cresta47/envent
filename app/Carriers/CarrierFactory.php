<?php

namespace App\Carriers;

class CarrierFactory
{
    public static function make(string $carrier): CarrierInterface
    {
        switch ($carrier) {
            case 'easypost':
                // return new EasyPostCarrier();
            case 'fedex':
                // return new FedExCarrier();
            case 'ups':
                // return new UPSCarrier();
            default:
                throw new \InvalidArgumentException("Invalid carrier: {$carrier}");
        }
    }
}
