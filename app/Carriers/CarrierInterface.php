<?php

namespace App\Carriers;

interface CarrierInterface
{
    /**
     * Create a shipping label.
     */
    public function createLabel(array $packageDetails): string;

    /**
     * Track a shipment.
     */
    public function track(string $trackingId): array;
}
