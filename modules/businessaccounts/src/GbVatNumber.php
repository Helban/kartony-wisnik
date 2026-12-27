<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/**
 * A British VAT number: nine digits, the last two of them check the others. HMRC calls it the "modulus 97" check
 * (gov.uk, manual VATAFRS2500). Numbers given out since 2010 leave a remainder of 42 instead of 0.
 */
final class GbVatNumber implements TaxNumber
{
    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 10, 1];
    private const REMAINDERS = [0, 42];

    private function __construct(private readonly string $digits)
    {
    }

    /** Accepts dashes, spaces and the GB prefix. Null when the number cannot be right. */
    public static function fromText(string $text): ?self
    {
        $digits = (string) preg_replace('/^GB|[\s\x{00A0}-]/ui', '', trim($text));
        if (!preg_match('/^\d{9}$/', $digits) || (int) $digits === 0) {
            return null;
        }
        $sum = 0;
        foreach (self::WEIGHTS as $position => $weight) {
            $sum += $weight * (int) $digits[$position];
        }

        return in_array($sum % 97, self::REMAINDERS, true) ? new self($digits) : null;
    }

    public function digits(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return 'GB ' . implode(' ', [substr($this->digits, 0, 3), substr($this->digits, 3, 4), substr($this->digits, 7, 2)]);
    }
}
