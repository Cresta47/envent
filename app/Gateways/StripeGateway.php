<?php

namespace App\Gateways;

class StripeGateway implements GatewayInterface
{
    public function processPayment(array $paymentData): bool
    {
        // Integration with Stripe goes here
        return true;
    }
}
