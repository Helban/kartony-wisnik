<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** The number of a country whose check digits the module does not know: only its length and characters are looked at. */
final class UncheckedTaxNumber implements TaxNumber
{
    private function __construct(private readonly string $characters)
    {
    }

    public static function fromText(string $text): ?self
    {
        $characters = strtoupper((string) preg_replace('/[\s\x{00A0}.\/-]/u', '', $text));

        return preg_match('/^(?=.*\d)[A-Z\d]{5,15}$/', $characters) ? new self($characters) : null;
    }

    public function digits(): string
    {
        return $this->characters;
    }

    public function formatted(): string
    {
        return $this->characters;
    }
}
