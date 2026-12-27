<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

use KartonyWisnik\LockerDelivery\LockerCarrier;

/** Carriers with prices by the weight of the whole order. */
final class DeliverySeeder
{
    private const HIDE_WHEN_TOO_HEAVY = true;
    private const CHEAPEST = -1;
    /** PrestaShop ends a range just before its upper limit, and "to 30 kg" includes 30 kg. */
    private const A_GRAM = 0.001;

    public function __construct(private readonly \Language $language, private readonly Vat $vat)
    {
    }

    public function seed(string $file): void
    {
        $kept = [];
        foreach (json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $row) {
            $carrier = isset($row['module']) ? LockerCarrier::current() : $this->carrierNamed($row['name']);
            if (!$carrier) {
                throw new \RuntimeException('No carrier for ' . $row['name']);
            }
            $carrier->name = $row['name'];
            $carrier->delay = [(int) $this->language->id => $row['delay']];
            $carrier->range_behavior = self::HIDE_WHEN_TOO_HEAVY;
            if (isset($row['module'])) {
                $carrier->max_weight = end($row['prices'])['to_kg'];
            }
            $carrier->update();
            $carrier->setTaxRulesGroup($this->vat->rulesId(), true);
            $this->setPrices($carrier, $row['prices']);
            $this->dropLogo((int) $carrier->id);
            $kept[] = (int) $carrier->id;
        }
        \Db::getInstance()->update('carrier', ['deleted' => 1], 'id_carrier NOT IN (' . implode(', ', $kept) . ')');
        // The cart shows the cheapest delivery until the customer chooses one.
        \Configuration::updateValue('PS_CARRIER_DEFAULT', self::CHEAPEST);
    }

    /** PrestaShop comes with a picture of a lorry for its sample carrier, and ours may get the same number. */
    private function dropLogo(int $carrierId): void
    {
        $logo = _PS_SHIP_IMG_DIR_ . $carrierId . '.jpg';
        if (is_file($logo)) {
            unlink($logo);
        }
    }

    private function carrierNamed(string $name): \Carrier
    {
        $known = (int) \Db::getInstance()->getValue(
            (new \DbQuery())->select('id_carrier')->from('carrier')->where("name = '" . pSQL($name) . "' AND deleted = 0")
        );
        if ($known) {
            return new \Carrier($known);
        }
        $carrier = new \Carrier();
        $carrier->name = $name;
        $carrier->delay = [(int) $this->language->id => $name];
        $carrier->active = true;
        $carrier->shipping_handling = false;
        $carrier->shipping_method = \Carrier::SHIPPING_METHOD_WEIGHT;
        $carrier->add();
        $carrier->setGroups(array_map(intval(...), array_column(\Group::getGroups((int) $this->language->id), 'id_group')));

        // Adding a carrier gives it a reference that only a fresh object knows.
        return new \Carrier((int) $carrier->id);
    }

    /** @param list<array{to_kg: float, gross: float}> $prices */
    private function setPrices(\Carrier $carrier, array $prices): void
    {
        $zoneId = (int) (new \Country((int) \Configuration::get('PS_COUNTRY_DEFAULT')))->id_zone;
        if (!$carrier->checkCarrierZone((int) $carrier->id, $zoneId)) {
            $carrier->addZone($zoneId);
        }
        $db = \Db::getInstance();
        $db->delete('delivery', 'id_carrier = ' . (int) $carrier->id);
        $db->delete('range_weight', 'id_carrier = ' . (int) $carrier->id);
        $fromKg = 0;
        foreach ($prices as $price) {
            $range = new \RangeWeight();
            $range->id_carrier = (int) $carrier->id;
            $range->delimiter1 = $fromKg;
            $range->delimiter2 = $price['to_kg'] + self::A_GRAM;
            $range->add();
            $db->delete('delivery', 'id_range_weight = ' . (int) $range->id);
            $carrier->addDeliveryPrice([[
                'id_carrier' => (int) $carrier->id,
                'id_range_weight' => (int) $range->id,
                'id_range_price' => 0,
                'id_zone' => $zoneId,
                'price' => $this->vat->net($price['gross']),
            ]]);
            $fromKg = $price['to_kg'];
        }
    }
}
