<?php

namespace App\Payments;

class StripeGateway implements GatewayInterface
{
    public function charge(float $amount, string $token): bool
    {
        // Stripe integration logic
        return true;
    }

    public function refund(string $transactionId): bool
    {
        // Stripe refund logic
        return true;
    }
}
