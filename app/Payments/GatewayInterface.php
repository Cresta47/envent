<?php

namespace App\Payments;

interface GatewayInterface
{
    public function charge(float $amount, string $token): bool;
    public function refund(string $transactionId): bool;
}
