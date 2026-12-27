<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** Whose tax numbers the shop asks for. The country the shop is in decides. */
enum TaxSystem: string
{
    case Poland = 'PL';
    case Britain = 'GB';
    case Elsewhere = '';

    public static function ofShop(): self
    {
        return self::tryFrom((string) \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT'))) ?? self::Elsewhere;
    }

    public function read(string $text): ?TaxNumber
    {
        return match ($this) {
            self::Poland => Nip::fromText($text),
            self::Britain => GbVatNumber::fromText($text),
            self::Elsewhere => UncheckedTaxNumber::fromText($text),
        };
    }
}
