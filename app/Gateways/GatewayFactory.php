<?php

namespace App\Gateways;

use InvalidArgumentException;

class GatewayFactory
{
    public static function make(string $provider): GatewayInterface
    {
        return match ($provider) {
            'stripe' => new StripeGateway(),
            default => throw new InvalidArgumentException("Unsupported gateway provider: $provider"),
        };
    }
}