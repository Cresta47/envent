<?php

namespace App\Gateways;

class StripeGateway implements GatewayInterface
{
    public function charge($amount, $token): bool
    {
        // Integration code here
        return true;
    }
}