<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\BusinessAccounts\UncheckedTaxNumber;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class UncheckedTaxNumberTest extends TestCase
{
    #[TestWith(['DE 136 695 976', 'DE136695976'])]
    #[TestWith(['12-3456789', '123456789'])]
    #[TestWith(['fr 40 303265045', 'FR40303265045'])]
    public function testTakesNumbersOfOtherCountries(string $text, string $stored): void
    {
        self::assertSame($stored, UncheckedTaxNumber::fromText($text)?->digits());
    }

    #[TestWith([''])]
    #[TestWith(['1234'])]
    #[TestWith(['company'])]
    #[TestWith(['12345678901234567890'])]
    #[TestWith(['<b>12345</b>'])]
    public function testRejectsWhatIsNoNumber(string $text): void
    {
        self::assertNull(UncheckedTaxNumber::fromText($text));
    }
}
