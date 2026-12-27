<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** A Polish tax number: ten digits, the last of them checks the others. */
final class Nip implements TaxNumber
{
    private const WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    private function __construct(private readonly string $digits)
    {
    }

    /** Accepts dashes, spaces and the PL prefix. Null when the number cannot be right. */
    public static function fromText(string $text): ?self
    {
        $digits = (string) preg_replace('/^PL|[\s\x{00A0}-]/ui', '', trim($text));
        if (!preg_match('/^[1-9]\d{9}$/', $digits)) {
            return null;
        }
        $sum = 0;
        foreach (self::WEIGHTS as $position => $weight) {
            $sum += $weight * (int) $digits[$position];
        }

        // A remainder of 10 has no digit to stand for it: such numbers are never given out.
        return $sum % 11 === (int) $digits[9] ? new self($digits) : null;
    }

    public function digits(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return implode('-', [substr($this->digits, 0, 3), substr($this->digits, 3, 3), substr($this->digits, 6, 2), substr($this->digits, 8, 2)]);
    }
}
