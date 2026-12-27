<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\PriceNotes\PriceHistory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PriceHistoryTest extends TestCase
{
    /** @return iterable<string, array{array<int, float>, ?float}> prices by the number of days ago they came in */
    public static function histories(): iterable
    {
        yield 'lower within the 30 days' => [[60 => 7.29, 20 => 6.99, 13 => 7.29, 5 => 6.59], 6.99];
        yield 'lower only before them' => [[60 => 5.99, 50 => 7.29, 5 => 6.59], 7.29];
        yield 'a low price that lasted into them' => [[60 => 5.99, 34 => 7.29, 5 => 6.59], 5.99];
        yield 'a low price that ended the moment they began' => [[60 => 5.99, 35 => 7.29, 5 => 6.59], 7.29];
        yield 'the same price all along before the reduction' => [[60 => 7.29, 5 => 6.59], 7.29];
        yield 'no other price known' => [[5 => 6.59], null];
        yield 'nothing known' => [[], null];
    }

    /** @param array<int, float> $prices */
    #[DataProvider('histories')]
    public function testTheLowestPriceOfThe30DaysBeforeTheReduction(array $prices, ?float $expected): void
    {
        $today = new \DateTimeImmutable('2026-12-27 12:00');
        $changes = [];
        foreach ($prices as $daysAgo => $price) {
            $changes[] = ['price' => $price, 'shown_from' => $today->modify("-$daysAgo days")];
        }

        self::assertSame($expected, PriceHistory::lowestBefore($changes, 30));
    }
}
