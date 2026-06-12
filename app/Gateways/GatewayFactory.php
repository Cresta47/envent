<?php

namespace App\Gateways;

use Exception;

class GatewayFactory
{
    public static function make(string $gatewayName): GatewayInterface
    {
        return match ($gatewayName) {
            'stripe' => new StripeGateway(),
            default => throw new Exception("Gateway not supported: {$gatewayName}"),
        };
    }
}
