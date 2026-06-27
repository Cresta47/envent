<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signature = (string) $request->header('X-Webhook-Signature');
        $secret = (string) config('services.webhook.secret');

        if (empty($signature) || !hash_equals($secret, $signature)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid webhook signature');
        }

        return $next($request);
    }
}
