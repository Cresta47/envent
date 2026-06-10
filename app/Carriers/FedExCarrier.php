<?php

namespace App\Carriers;

class FedExCarrier implements CarrierInterface
{
    public function createLabel(array $packageDetails): string
    {
        return 'FEDEX_LABEL_XYZ';
    }

    public function track(string $trackingId): array
    {
        return ['status' => 'in_transit'];
    }
}
