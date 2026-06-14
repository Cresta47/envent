<?php

namespace App\Carriers;

interface CarrierInterface
{
    public function createLabel(array $dimensions, float $weight): string;
}