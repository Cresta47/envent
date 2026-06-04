<?php

namespace App\Logistics;

class FedExCarrier implements CarrierInterface
{
    public function createLabel(array $shipmentData): array
    {
        return ['tracking_number' => 'FEDEX_' . uniqid(), 'label_url' => 'http://example.com/label.pdf'];
    }

    public function track(string $trackingNumber): array
    {
        return ['status' => 'in_transit'];
    }
}
