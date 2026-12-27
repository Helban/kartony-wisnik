<?php

declare(strict_types=1);

namespace KartonyWisnik\LockerDelivery;

/** The locker chosen for a cart. An order keeps the number of its cart, so the choice needs no copy. */
final class Choice
{
    public const TABLE = 'lockerdelivery_choice';

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_cart` INT UNSIGNED NOT NULL,
                `code` VARCHAR(32) NOT NULL,
                PRIMARY KEY (`id_cart`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    public function save(int $cartId, string $code): void
    {
        \Db::getInstance()->insert(self::TABLE, ['id_cart' => $cartId, 'code' => pSQL($code)], false, true, \Db::REPLACE);
    }

    public function ofCart(int $cartId): string
    {
        $query = (new \DbQuery())->select('code')->from(self::TABLE)->where('id_cart = ' . $cartId);

        return (string) \Db::getInstance()->getValue($query);
    }
}
