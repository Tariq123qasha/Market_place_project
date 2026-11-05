<?php
// app/Http/Middleware/VerifyPaymentWebhook.php

namespace App\Http\Middleware;

use App\Services\PaymentService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentWebhook
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function handle(Request $request, Closure $next, string $gateway): Response
    {
        $payload = $request->all();
        $signature = $request->header('X-Signature', '');

        if (!$this->paymentService->verifyWebhookSignature($gateway, $payload, $signature)) {
            \Log::warning('Invalid webhook signature', [
                'gateway' => $gateway,
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        return $next($request);
    }
}