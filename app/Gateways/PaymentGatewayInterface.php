<?php

namespace App\Gateways;

interface PaymentGatewayInterface
{
    /**
     * Charge a given amount to a payment source.
     */
    public function charge(float $amount, string $source): bool;

    /**
     * Refund a given transaction.
     */
    public function refund(string $transactionId): bool;
}
