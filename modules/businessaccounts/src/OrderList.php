<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** An order pasted from a spreadsheet or read from a CSV file: a reference and a quantity in each row. */
final class OrderList
{
    public const MOST_ROWS = 300;
    /** More than any shelf holds, and still a number this class can read back. */
    private const MOST_PIECES = 999999;

    /**
     * @param array<string, int> $quantities by reference, in the order of the first appearance
     * @param list<array{row: int, text: string}> $unreadable
     */
    private function __construct(public readonly array $quantities, public readonly array $unreadable, public readonly bool $isCut)
    {
    }

    public static function fromText(string $text): self
    {
        $rows = preg_split('/\R/u', self::toUtf8($text)) ?: [];
        $quantities = [];
        $unreadable = [];
        $read = 0;
        foreach ($rows as $index => $row) {
            $row = trim($row);
            if ($row === '') {
                continue;
            }
            if (++$read > self::MOST_ROWS) {
                return new self($quantities, $unreadable, true);
            }
            $line = self::readRow($row);
            if ($line) {
                [$reference, $quantity] = $line;
                $quantities[$reference] = min(self::MOST_PIECES, ($quantities[$reference] ?? 0) + $quantity);
            } elseif ($read > 1 || !self::isHeading($row)) {
                $unreadable[] = ['row' => $index + 1, 'text' => mb_substr($row, 0, 80)];
            }
        }

        return new self($quantities, $unreadable, false);
    }

    /** @return array{string, int}|null */
    private static function readRow(string $row): ?array
    {
        $cells = str_getcsv($row, self::separatorOf($row), '"', '');
        if (count($cells) < 2) {
            $cells = preg_split('/\s+/u', $row, 2) ?: [];
        }
        $reference = mb_strtoupper(trim((string) ($cells[0] ?? '')));
        $quantity = self::readQuantity((string) ($cells[1] ?? ''));

        return $reference !== '' && mb_strlen($reference) <= 64 && $quantity ? [$reference, $quantity] : null;
    }

    private static function separatorOf(string $row): string
    {
        foreach ([';', "\t", ','] as $separator) {
            if (str_contains($row, $separator)) {
                return $separator;
            }
        }

        return ';';
    }

    /** "1 000", "25 szt." and the "25,00" of a spreadsheet are whole pieces. "2,5" is not, and "1,000" could be both. */
    private static function readQuantity(string $text): ?int
    {
        $digits = (string) preg_replace('/[\s\x{00A0}\x{202F}]|szt\.?$/ui', '', trim($text));
        if (!preg_match('/^(\d{1,6})(?:[.,]0{1,2})?$/', $digits, $match)) {
            return null;
        }
        $quantity = (int) $match[1];

        return $quantity ?: null;
    }

    private static function isHeading(string $row): bool
    {
        return !preg_match('/\d/', $row);
    }

    /** Excel in Poland saves CSV in Windows-1250 unless asked otherwise. */
    private static function toUtf8(string $text): string
    {
        $text = str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;

        return mb_check_encoding($text, 'UTF-8') ? $text : (string) iconv('CP1250', 'UTF-8//IGNORE', $text);
    }
}
