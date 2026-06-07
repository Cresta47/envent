<?php

namespace App\Gateways;

use Exception;

class PaymentGatewayFactory
{
    public static function create(string $type): PaymentGatewayInterface
    {
        switch ($type) {
            case 'stripe':
                // return new StripeGateway();
                throw new Exception("Stripe Gateway not yet implemented");
            case 'paypal':
                // return new PayPalGateway();
                throw new Exception("PayPal Gateway not yet implemented");
            default:
                throw new Exception("Unsupported payment gateway: {$type}");
        }
    }
}
