<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/**
 * The details a demo shop fills in for its visitors, from the country the shop is in. The British ones cannot belong to
 * anybody: no postcode ends in C and V, and Ofcom keeps numbers from 07700 900000 to 900999 for films.
 *
 * @phpstan-type Visitor array{person: array<string, string>, mailbox: string, company: array{name: string, tax_number: string, mailbox: string, address_name: string}}
 */
final class MadeUpVisitor
{
    private const OTHER_COUNTRIES = 'gb';

    /** @return Visitor */
    public static function ofShop(): array
    {
        $country = strtolower((string) \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT')));
        $file = self::file($country);

        return json_decode((string) file_get_contents(is_file($file) ? $file : self::file(self::OTHER_COUNTRIES)), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function file(string $country): string
    {
        return dirname(__DIR__) . "/data/visitor-$country.json";
    }
}
