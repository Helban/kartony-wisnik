<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\SandboxCard\StripeCheckout;
use KartonyWisnik\SandboxCard\StripeError;
use KartonyWisnik\SandboxCard\Verdict;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SandboxCardTest extends TestCase
{
    #[TestWith(['sk_live_abc123'])]
    #[TestWith(['rk_live_abc123'])]
    #[TestWith(['pk_test_abc123'])]
    #[TestWith([''])]
    public function testOnlyATestKeyOpensTheClient(string $key): void
    {
        $this->expectException(StripeError::class);

        new StripeCheckout($key);
    }

    #[TestWith(['cs_test_a1B2', true])]
    #[TestWith(['cs_live_a1B2', false])]
    #[TestWith(['cs_test_', false])]
    #[TestWith(['cs_test_a1/../../payment_intents', false])]
    #[TestWith(['', false])]
    public function testOnlySandboxSessionsAreLookedUp(string $text, bool $expected): void
    {
        self::assertSame($expected, StripeCheckout::isSessionId($text));
    }

    #[TestWith([22.74, 2274])]
    #[TestWith([0.29, 29])]
    #[TestWith([1.15, 115])]
    public function testNoPennyIsLostOnTheWay(float $pounds, int $pence): void
    {
        self::assertSame($pence, StripeCheckout::inPence($pounds));
    }

    #[TestWith(['paid', 2274, 'gbp', Verdict::Paid])]
    #[TestWith(['unpaid', 2274, 'gbp', Verdict::Unpaid])]
    #[TestWith(['no_payment_required', 2274, 'gbp', Verdict::Unpaid])]
    #[TestWith(['paid', 2273, 'gbp', Verdict::PaidForSomethingElse])]
    #[TestWith(['paid', 2275, 'gbp', Verdict::PaidForSomethingElse])]
    #[TestWith(['paid', 2274, 'pln', Verdict::PaidForSomethingElse])]
    public function testAnOrderNeedsThePaymentMadeForIt(string $status, int $pence, string $currency, Verdict $expected): void
    {
        self::assertSame($expected, Verdict::on(['payment_status' => $status, 'amount_total' => $pence, 'currency' => $currency], 22.74, 'GBP'));
    }
}
