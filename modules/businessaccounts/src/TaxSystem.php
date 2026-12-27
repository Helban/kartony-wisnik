<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** Countries whose tax numbers the module can check. The one the shop is in decides. */
enum TaxSystem: string
{
    case Poland = 'PL';
    case Britain = 'GB';

    /** A shop in any other country is asked for a British number until its own is added here. */
    public static function ofShop(): self
    {
        return self::tryFrom((string) \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT'))) ?? self::Britain;
    }

    public function read(string $text): ?TaxNumber
    {
        return match ($this) {
            self::Poland => Nip::fromText($text),
            self::Britain => GbVatNumber::fromText($text),
        };
    }
}
