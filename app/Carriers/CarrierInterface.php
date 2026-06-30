<?php

namespace App\Carriers;

interface CarrierInterface
{
    public function createLabel(array $data);
}
