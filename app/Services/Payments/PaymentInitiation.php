<?php

namespace App\Services\Payments;

class PaymentInitiation
{
    public function __construct(
        public readonly string $reference,
        public readonly ?string $redirectUrl,
        public readonly array $payload = [],
    ) {}
}
