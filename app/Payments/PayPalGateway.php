<?php

namespace App\Payments;

class PayPalGateway implements GatewayInterface
{
    public function charge(float $amount, string $token): bool
    {
        // PayPal integration logic
        return true;
    }

    public function refund(string $transactionId): bool
    {
        // PayPal refund logic
        return true;
    }
}
