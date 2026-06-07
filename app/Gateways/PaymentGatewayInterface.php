<?php

namespace App\Gateways;

interface PaymentGatewayInterface
{
    public function charge(float $amount, string $paymentMethodId): bool;
    public function refund(string $transactionId): bool;
}
