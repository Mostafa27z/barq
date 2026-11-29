<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class MockPaymentGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, string $method, array $context = []): array
    {
        return [
            'status' => 'paid',
            'transaction_reference' => 'MOCK-' . strtoupper(Str::random(10)),
        ];
    }

    public function refund(string $transactionReference, float $amount): array
    {
        return [
            'status' => 'refunded',
            'refund_reference' => 'RFND-' . strtoupper(Str::random(10)),
        ];
    }
}
