<?php

declare(strict_types=1);

namespace KartonyWisnik\PriceNotes;

/**
 * Every ordinary price a visitor has been shown, from the moment it was first shown. Writing it down when it is shown
 * covers changes that raise no event, such as a promotion that runs out at midnight.
 */
final class PriceHistory
{
    public const TABLE = 'pricenotes_history';
    private const DAYS_BEFORE_REDUCTION = 30;

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_product` INT UNSIGNED NOT NULL,
                `shown_from` DATETIME NOT NULL,
                `price` DECIMAL(20,2) NOT NULL,
                PRIMARY KEY (`id_product`, `shown_from`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    public function record(int $productId, float $price, ?\DateTimeImmutable $shownFrom = null): void
    {
        \Db::getInstance()->insert(self::TABLE, [
            'id_product' => $productId,
            'shown_from' => ($shownFrom ?? new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'price' => number_format($price, 2, '.', ''),
        ], false, true, \Db::INSERT_IGNORE);
    }

    public function recordIfChanged(int $productId, float $price): void
    {
        $changes = $this->changes($productId);
        if (!$changes || abs(end($changes)['price'] - $price) >= 0.01) {
            $this->record($productId, $price);
        }
    }

    public function isLatest(int $productId, float $price): bool
    {
        $changes = $this->changes($productId);

        return $changes && abs(end($changes)['price'] - $price) < 0.01;
    }

    /** The lowest price of the 30 days before the present one came in, or null when there was no other price before it. */
    public function lowestBeforeReduction(int $productId): ?float
    {
        return self::lowestBefore($this->changes($productId), self::DAYS_BEFORE_REDUCTION);
    }

    /** @param list<array{price: float, shown_from: \DateTimeImmutable}> $changes from the oldest */
    public static function lowestBefore(array $changes, int $days): ?float
    {
        $present = array_pop($changes);
        if (!$present || !$changes) {
            return null;
        }
        $windowStart = $present['shown_from']->modify("-$days days");
        $lowest = null;
        $shownUntil = $present['shown_from'];
        foreach (array_reverse($changes) as $change) {
            if ($shownUntil <= $windowStart) {
                break;
            }
            $lowest = min($lowest ?? $change['price'], $change['price']);
            $shownUntil = $change['shown_from'];
        }

        return $lowest;
    }

    /** @return list<array{price: float, shown_from: \DateTimeImmutable}> from the oldest */
    private function changes(int $productId): array
    {
        $rows = \Db::getInstance()->executeS(
            (new \DbQuery())->select('price, shown_from')->from(self::TABLE)->where('id_product = ' . $productId)->orderBy('shown_from ASC')
        ) ?: [];

        return array_map(static fn (array $row): array => [
            'price' => (float) $row['price'],
            'shown_from' => new \DateTimeImmutable($row['shown_from']),
        ], $rows);
    }
}
