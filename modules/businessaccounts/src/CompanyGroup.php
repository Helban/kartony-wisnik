<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** The customer group of approved companies. Prices for it are set in the panel like for any other group. */
final class CompanyGroup
{
    public const SETTING = 'BUSINESSACCOUNTS_GROUP';

    /** @param array<int, string> $names by language */
    public static function create(array $names): bool
    {
        if (\Validate::isLoadedObject(new \Group(self::id()))) {
            return true;
        }
        $group = new \Group();
        $group->name = $names;
        $group->price_display_method = PS_TAX_EXC;
        $group->show_prices = true;

        return $group->add() && \Configuration::updateValue(self::SETTING, (int) $group->id) && self::copyAccess((int) $group->id);
    }

    public static function id(): int
    {
        return (int) \Configuration::get(self::SETTING);
    }

    public static function add(\Customer $customer): void
    {
        $customer->addGroups([self::id()]);
        $customer->id_default_group = self::id();
        $customer->update();
    }

    public static function remove(\Customer $customer): void
    {
        $customer->updateGroup(array_values(array_diff($customer->getGroups(), [self::id()])));
        if ((int) $customer->id_default_group === self::id()) {
            $customer->id_default_group = (int) \Configuration::get('PS_CUSTOMER_GROUP');
            $customer->update();
        }
    }

    /** A new group sees no categories, modules or carriers until somebody allows them. */
    private static function copyAccess(int $groupId): bool
    {
        $db = \Db::getInstance();
        $like = (int) \Configuration::get('PS_CUSTOMER_GROUP');
        $copied = true;
        foreach (['category_group' => 'id_category', 'module_group' => 'id_module, id_shop', 'carrier_group' => 'id_carrier'] as $table => $columns) {
            $copied = $db->execute(sprintf(
                'INSERT IGNORE INTO `%1$s%2$s` (%3$s, id_group) SELECT %3$s, %4$d FROM `%1$s%2$s` WHERE id_group = %5$d',
                _DB_PREFIX_,
                $table,
                $columns,
                $groupId,
                $like,
            )) && $copied;
        }

        return $copied;
    }
}
