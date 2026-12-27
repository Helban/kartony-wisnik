<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/** Nothing is ever sent from a demo shop, so nothing may run out. */
final class Shelves
{
    private const PIECES = 5000;

    public static function fill(): void
    {
        \Db::getInstance()->execute(sprintf(
            'UPDATE `%sstock_available` SET quantity = %2$d, physical_quantity = %2$d, reserved_quantity = 0',
            _DB_PREFIX_,
            self::PIECES,
        ));
    }
}
