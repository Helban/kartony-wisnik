<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\SandboxBlik\PaymentState;
use KartonyWisnik\SandboxBlik\StripeClient;
use KartonyWisnik\SandboxBlik\StripeError;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SandboxBlikTest extends TestCase
{
    #[TestWith(['sk_live_abc123'])]
    #[TestWith(['rk_live_abc123'])]
    #[TestWith(['pk_test_abc123'])]
    #[TestWith(["sk_test_abc\nsk_live_abc"])]
    #[TestWith([''])]
    public function testOnlyATestKeyOpensTheClient(string $key): void
    {
        $this->expectException(StripeError::class);

        new StripeClient($key);
    }

    #[TestWith(['sk_test_abc123'])]
    #[TestWith(['rk_test_abc123'])]
    public function testATestKeyIsAccepted(string $key): void
    {
        self::assertTrue(StripeClient::isTestKey($key));
    }

    #[TestWith(['succeeded', PaymentState::Paid])]
    #[TestWith(['requires_payment_method', PaymentState::Failed])]
    #[TestWith(['canceled', PaymentState::Failed])]
    #[TestWith(['requires_action', PaymentState::Waiting])]
    #[TestWith(['processing', PaymentState::Waiting])]
    public function testWhatTheBankSaid(string $status, PaymentState $expected): void
    {
        self::assertSame($expected, PaymentState::fromStripe($status));
    }

    #[TestWith([60.15, 6015])]
    #[TestWith([1.15, 115])]
    #[TestWith([1234.0, 123400])]
    public function testZlotysAreCountedInGroszeWithoutLosingOne(float $zlotys, int $grosze): void
    {
        self::assertSame($grosze, StripeClient::inGrosze($zlotys));
    }
}
