<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/**
 * Counts what visitors do in a clock hour, from one connection and from everybody. The address of a visitor is kept only
 * as a hash that changes every hour.
 */
final class Limits
{
    public const TABLE = 'demoguard_counter';
    private const HOURS_KEPT = 2;
    private const EVERYBODY = 'everybody';

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `action` VARCHAR(16) NOT NULL,
                `visitor` CHAR(64) NOT NULL,
                `hour` INT UNSIGNED NOT NULL,
                `times` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`action`, `visitor`, `hour`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /** Counts the visitor in and says whether they are still within the limit. */
    public function allow(GuardedAction $action): bool
    {
        $hour = self::hour();
        $visitor = hash_hmac('sha256', self::connection() . '|' . $hour, _COOKIE_KEY_);
        // A robot that keeps asking after a refusal uses up only its own limit, not everybody's.
        if ($this->count($action, $visitor, $hour) > $action->mostFromOneConnection()) {
            return false;
        }

        return $this->count($action, self::EVERYBODY, $hour) <= $action->mostFromEverybody();
    }

    public function forgetOld(): void
    {
        \Db::getInstance()->delete(self::TABLE, '`hour` <= ' . (self::hour() - self::HOURS_KEPT));
    }

    /** One statement raises the counter, so requests sent at once cannot all read the same number. */
    private function count(GuardedAction $action, string $visitor, int $hour): int
    {
        $db = \Db::getInstance();
        $db->execute(sprintf(
            "INSERT INTO `%s` (`action`, `visitor`, `hour`, `times`) VALUES ('%s', '%s', %d, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE `times` = LAST_INSERT_ID(`times` + 1)",
            _DB_PREFIX_ . self::TABLE,
            pSQL($action->value),
            pSQL($visitor),
            $hour,
        ));

        return (int) $db->getValue('SELECT LAST_INSERT_ID()', false);
    }

    /**
     * The address the server sees. Headers such as X-Forwarded-For come from the visitor and would let them be anybody:
     * behind a proxy, set REMOTE_ADDR in the server. In IPv6 one household has a whole network, its first half.
     */
    private static function connection(): string
    {
        $address = (string) inet_pton($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        return bin2hex(strlen($address) === 16 ? substr($address, 0, 8) : $address);
    }

    private static function hour(): int
    {
        return intdiv(time(), 3600);
    }
}
