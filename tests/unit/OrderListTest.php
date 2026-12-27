<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\BusinessAccounts\OrderList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderListTest extends TestCase
{
    /** @return iterable<string, array{string, array<string, int>}> */
    public static function lists(): iterable
    {
        yield 'semicolons' => ["KK-302015; 100\nTP-BR-50;6", ['KK-302015' => 100, 'TP-BR-50' => 6]];
        yield 'pasted from a spreadsheet' => ["KK-302015\t100\r\nTP-BR-50\t6\r\n", ['KK-302015' => 100, 'TP-BR-50' => 6]];
        yield 'commas and quotes' => ['"KK-302015","100",uwagi', ['KK-302015' => 100]];
        yield 'only a space' => ['KK-302015   100', ['KK-302015' => 100]];
        yield 'a heading, empty rows and small letters' => ["Symbol;Ilość\n\nkk-302015;25", ['KK-302015' => 25]];
        yield 'the same reference twice' => ["KK-302015;25\nKK-302015;75", ['KK-302015' => 100]];
        yield 'thousands, pieces and decimals of a spreadsheet' => ["A-1;1 000\nA-2;25 szt.\nA-3;25,00", ['A-1' => 1000, 'A-2' => 25, 'A-3' => 25]];
        yield 'a byte order mark' => ["\u{FEFF}KK-302015;100", ['KK-302015' => 100]];
    }

    /** @param array<string, int> $expected */
    #[DataProvider('lists')]
    public function testReads(string $text, array $expected): void
    {
        $list = OrderList::fromText($text);

        self::assertSame($expected, $list->quantities);
        self::assertSame([], $list->unreadable);
    }

    public function testSaysWhichRowsItCouldNotRead(): void
    {
        $list = OrderList::fromText("KK-302015;100\nTP-BR-50;sześć\nTP-BR-50;2,5\nKK-1;0\nKK-2;-5\nKK-3\nKK-4;1,000\nKK-5;1.000\nKK-6;2500000");

        self::assertSame(['KK-302015' => 100], $list->quantities);
        self::assertSame([2, 3, 4, 5, 6, 7, 8, 9], array_column($list->unreadable, 'row'));
    }

    public function testReadsPolishLettersFromExcel(): void
    {
        $list = OrderList::fromText((string) iconv('UTF-8', 'CP1250', "Symbol;Ilość\nŻÓŁTA-1;5"));

        self::assertSame(['ŻÓŁTA-1' => 5], $list->quantities);
    }

    public function testStopsAtTheLimit(): void
    {
        $rows = array_map(static fn (int $number): string => "A-$number;1", range(1, OrderList::MOST_ROWS + 1));
        $list = OrderList::fromText(implode("\n", $rows));

        self::assertCount(OrderList::MOST_ROWS, $list->quantities);
        self::assertTrue($list->isCut);
    }
}
