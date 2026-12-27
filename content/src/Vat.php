<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

final class Vat
{
    private const PERCENT = 23;

    /** The tax rule that gives the Polish rate in the default country. */
    public static function rulesId(): int
    {
        $address = new \Address();
        $address->id_country = (int) \Configuration::get('PS_COUNTRY_DEFAULT');
        foreach (\TaxRulesGroup::getTaxRulesGroups() as $group) {
            $rate = \TaxManagerFactory::getManager($address, (int) $group['id_tax_rules_group'])->getTaxCalculator()->getTotalRate();
            if ((int) $rate === self::PERCENT) {
                return (int) $group['id_tax_rules_group'];
            }
        }

        throw new \RuntimeException('No tax rule with ' . self::PERCENT . '% for the default country');
    }
}
