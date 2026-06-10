<?php

namespace App\Carriers;

class UPSCarrier implements CarrierInterface
{
    public function createLabel(array $packageDetails): string
    {
        return 'UPS_LABEL_XYZ';
    }

    public function track(string $trackingId): array
    {
        return ['status' => 'in_transit'];
    }
}
