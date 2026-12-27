<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

final class Vat
{
    public function __construct(private readonly int $percent)
    {
    }

    /** Six decimals are what PrestaShop keeps: fewer would not give the gross price back. */
    public function net(float $gross): float
    {
        return round($gross / (1 + $this->percent / 100), 6);
    }

    /** The tax rule that gives this rate in the default country. */
    public function rulesId(): int
    {
        $address = new \Address();
        $address->id_country = (int) \Configuration::get('PS_COUNTRY_DEFAULT');
        foreach (\TaxRulesGroup::getTaxRulesGroups() as $group) {
            $rate = \TaxManagerFactory::getManager($address, (int) $group['id_tax_rules_group'])->getTaxCalculator()->getTotalRate();
            if ((int) $rate === $this->percent) {
                return (int) $group['id_tax_rules_group'];
            }
        }

        throw new \RuntimeException('No tax rule with ' . $this->percent . '% for the default country');
    }
}
