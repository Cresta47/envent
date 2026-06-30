<?php

namespace App\Gateways;

interface PaymentGatewayInterface
{
    public function processPayment(array $data);
}
