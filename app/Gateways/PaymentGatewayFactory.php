<?php

namespace App\Gateways;

class PaymentGatewayFactory
{
    public static function make(string $gateway): PaymentGatewayInterface
    {
        switch ($gateway) {
            case 'stripe':
                // return new StripeGateway();
            case 'paypal':
                // return new PaypalGateway();
            default:
                throw new \InvalidArgumentException("Invalid payment gateway: {$gateway}");
        }
    }
}
