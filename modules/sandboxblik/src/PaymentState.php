<?php

declare(strict_types=1);

namespace KartonyWisnik\SandboxBlik;

enum PaymentState: string
{
    case Waiting = 'waiting';
    case Paid = 'paid';
    case Failed = 'failed';

    /** Statuses of a PaymentIntent: docs.stripe.com/payments/paymentintents/lifecycle */
    public static function fromStripe(string $status): self
    {
        return match ($status) {
            'succeeded' => self::Paid,
            'canceled', 'requires_payment_method' => self::Failed,
            default => self::Waiting,
        };
    }
}
