<?php

namespace App\Services\Payments;

class GatewayManager
{
    public function driver(?string $name = null): PaymentGateway
    {
        $name = $name ?: config('souq.payment.default');

        return match ($name) {
            'paymob' => app(PaymobGateway::class),
            'fake' => app(FakeGateway::class),
            default => throw new \InvalidArgumentException("Unknown payment gateway [{$name}]."),
        };
    }
}
