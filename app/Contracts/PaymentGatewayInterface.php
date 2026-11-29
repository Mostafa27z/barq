<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * Charge the requested amount via the configured payment method.
     *
     * @return array{status: string, transaction_reference: string}
     */
    public function charge(float $amount, string $method, array $context = []): array;

    /**
     * Refund a previous transaction.
     *
     * @return array{status: string, refund_reference: string}
     */
    public function refund(string $transactionReference, float $amount): array;
}
