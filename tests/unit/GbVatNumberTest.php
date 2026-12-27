<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\BusinessAccounts\GbVatNumber;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class GbVatNumberTest extends TestCase
{
    #[TestWith(['123456782'])]
    #[TestWith(['GB 123 4567 82'])]
    #[TestWith(['gb123-4567-82'])]
    public function testReadsTheWaysPeopleWriteIt(string $text): void
    {
        self::assertSame('GB 123 4567 82', GbVatNumber::fromText($text)?->formatted());
    }

    public function testKnowsTheNumbersGivenOutSince2010(): void
    {
        self::assertSame('123456727', GbVatNumber::fromText('123456727')?->digits());
    }

    #[TestWith(['123456783'], 'wrong check digits')]
    #[TestWith(['123456872'], 'two digits swapped')]
    #[TestWith(['12345678'], 'a digit short')]
    #[TestWith(['1234567820'], 'a digit too many')]
    #[TestWith(['000000000'], 'sums up, but is nobody\'s')]
    #[TestWith(['PL1234563218'], 'another country')]
    #[TestWith([''])]
    public function testRejectsWhatCannotBeRight(string $text): void
    {
        self::assertNull(GbVatNumber::fromText($text));
    }
}
