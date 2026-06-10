<?php

namespace App\Gateways;

class PayPalGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, string $source): bool
    {
        // PayPal specific implementation
        return true;
    }

    public function refund(string $transactionId): bool
    {
        // PayPal specific implementation
        return true;
    }
}
