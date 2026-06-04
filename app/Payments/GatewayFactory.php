<?php

namespace App\Payments;

use Exception;

class GatewayFactory
{
    public static function make(string $provider): GatewayInterface
    {
        return match ($provider) {
            'stripe' => new StripeGateway(),
            'paypal' => new PayPalGateway(),
            default => throw new Exception("Unsupported payment provider: {$provider}"),
        };
    }
}
