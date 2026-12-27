<?php

declare(strict_types=1);

namespace KartonyWisnik\SandboxCard;

/** What a payment page says about the cart it was opened for. */
enum Verdict
{
    case Paid;
    case Unpaid;
    case PaidForSomethingElse;

    /** @param array{payment_status: string, amount_total: int, currency: string} $session */
    public static function on(array $session, float $total, string $currencyIso): self
    {
        return match (true) {
            $session['payment_status'] !== 'paid' => self::Unpaid,
            $session['amount_total'] !== StripeCheckout::inPence($total) => self::PaidForSomethingElse,
            strcasecmp($session['currency'], $currencyIso) !== 0 => self::PaidForSomethingElse,
            default => self::Paid,
        };
    }
}
