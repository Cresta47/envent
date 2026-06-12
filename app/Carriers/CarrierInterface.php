<?php

namespace App\Carriers;

interface CarrierInterface
{
    public function createLabel(array $packageData): string;
}
