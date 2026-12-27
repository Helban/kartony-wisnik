<?php

declare(strict_types=1);

namespace KartonyWisnik\LockerDelivery;

/**
 * The carrier of this module. Its limits are those of the largest compartment of an InPost locker (inpost.pl and
 * inpost.co.uk, read on 27 December 2026; the weight is the Polish one, British lockers take 15 kg), so PrestaShop hides it by itself when a product in the cart is larger or the cart is heavier.
 */
final class LockerCarrier
{
    public const SETTING = 'LOCKERDELIVERY_CARRIER_REFERENCE';
    private const LIMITS_CM = ['max_width' => 38, 'max_height' => 41, 'max_depth' => 64];
    private const MAX_WEIGHT_KG = 25;

    /** @param array<int, string> $delay by language */
    public static function create(string $moduleName, string $name, array $delay): bool
    {
        $carrier = new \Carrier();
        $carrier->name = $name;
        $carrier->delay = $delay;
        $carrier->active = true;
        $carrier->is_module = true;
        $carrier->external_module_name = $moduleName;
        $carrier->need_range = true;
        $carrier->shipping_external = false;
        $carrier->shipping_handling = false;
        $carrier->shipping_method = \Carrier::SHIPPING_METHOD_WEIGHT;
        $carrier->max_weight = self::MAX_WEIGHT_KG;
        foreach (self::LIMITS_CM as $side => $limit) {
            $carrier->$side = $limit;
        }
        if (!$carrier->add()) {
            return false;
        }
        $carrier->setGroups(array_map(intval(...), array_column(\Group::getGroups((int) \Configuration::get('PS_LANG_DEFAULT')), 'id_group')));

        // The panel copies a carrier when it is edited. Its reference stays the same.
        return \Configuration::updateValue(self::SETTING, (int) $carrier->id_reference ?: (int) $carrier->id);
    }

    public static function remove(): bool
    {
        $carrier = self::current();
        if ($carrier) {
            $carrier->deleted = true;
            $carrier->update();
        }

        return \Configuration::deleteByName(self::SETTING);
    }

    public static function current(): ?\Carrier
    {
        return \Carrier::getCarrierByReference((int) \Configuration::get(self::SETTING)) ?: null;
    }

    public static function delivers(int $carrierId): bool
    {
        $reference = (int) \Configuration::get(self::SETTING);

        return $reference > 0 && (int) (new \Carrier($carrierId))->id_reference === $reference;
    }
}
