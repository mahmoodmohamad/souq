<?php

namespace App\Services\Payments;

class WebhookResult
{
    public function __construct(
        public readonly bool $valid,
        public readonly ?string $reference,
        public readonly string $status,
        public readonly array $payload = [],
    ) {}
}
