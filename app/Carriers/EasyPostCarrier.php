<?php

namespace App\Carriers;

class EasyPostCarrier implements CarrierInterface
{
    public function createLabel(array $packageDetails): string
    {
        return 'EASYPOST_LABEL_XYZ';
    }

    public function track(string $trackingId): array
    {
        return ['status' => 'in_transit'];
    }
}
