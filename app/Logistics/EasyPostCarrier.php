<?php

namespace App\Logistics;

class EasyPostCarrier implements CarrierInterface
{
    public function createLabel(array $shipmentData): array
    {
        return ['tracking_number' => 'EASYPOST_' . uniqid(), 'label_url' => 'http://example.com/label.pdf'];
    }

    public function track(string $trackingNumber): array
    {
        return ['status' => 'in_transit'];
    }
}
