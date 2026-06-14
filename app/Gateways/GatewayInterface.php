<?php

namespace App\Gateways;

interface GatewayInterface
{
    public function charge($amount, $token): bool;
}