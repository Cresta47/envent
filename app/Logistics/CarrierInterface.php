<?php

namespace App\Logistics;

interface CarrierInterface
{
    public function createLabel(array $shipmentData): array;
    public function track(string $trackingNumber): array;
}
