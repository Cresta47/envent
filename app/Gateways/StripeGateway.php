<?php

namespace App\Gateways;

class StripeGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, string $source): bool
    {
        // Stripe specific implementation
        return true;
    }

    public function refund(string $transactionId): bool
    {
        // Stripe specific implementation
        return true;
    }
}
