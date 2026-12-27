<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\BusinessAccounts\Nip;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class NipTest extends TestCase
{
    #[TestWith(['1234563218'])]
    #[TestWith(['123-456-32-18'])]
    #[TestWith([' PL 123 456 32 18 '])]
    public function testReadsTheWaysPeopleWriteIt(string $text): void
    {
        self::assertSame('123-456-32-18', Nip::fromText($text)?->formatted());
    }

    #[TestWith(['1234563219'], 'wrong check digit')]
    #[TestWith(['1234563281'], 'last two swapped')]
    #[TestWith(['123456321'], 'a digit short')]
    #[TestWith(['12345632180'], 'a digit too many')]
    #[TestWith(['0000000000'], 'sums up, but starts with a zero')]
    #[TestWith(['1234560020'], 'a remainder of ten taken for a zero')]
    #[TestWith(['DE123456321'], 'another country')]
    #[TestWith([''])]
    public function testRejectsWhatCannotBeRight(string $text): void
    {
        self::assertNull(Nip::fromText($text));
    }
}
