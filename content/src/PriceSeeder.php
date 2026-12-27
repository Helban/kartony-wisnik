<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

use KartonyWisnik\PriceNotes\PriceHistory;

/**
 * @phpstan-import-type CategoryRow from Catalogue
 * @phpstan-import-type ProductRow from Catalogue
 */
final class PriceSeeder
{
    private const VAT = 1.23;
    private const USE_BASE_PRICE = -1;

    /** Six decimals are what PrestaShop keeps: fewer would not give the gross price back. */
    public static function net(float $gross): float
    {
        return round($gross / self::VAT, 6);
    }

    /**
     * @param ProductRow $row
     * @param CategoryRow $category
     */
    public function seed(\Product $product, array $row, array $category): void
    {
        \SpecificPrice::deleteByProductId((int) $product->id);
        foreach (array_slice($row['prices'], 1) as $step => $gross) {
            $this->add($product, ['price' => self::net($gross), 'from_quantity' => $category['tiers'][$step + 1]]);
        }
        if (isset($row['promotion'])) {
            $this->promote($product, $row['prices'][0], $row['promotion']);
        }
    }

    /** @param array{price: float, earlier_price: float} $promotion */
    private function promote(\Product $product, float $gross, array $promotion): void
    {
        $this->add($product, [
            'price' => self::USE_BASE_PRICE,
            'from_quantity' => 1,
            'reduction' => round($gross - $promotion['price'], 2),
        ]);

        $history = new PriceHistory();
        \Db::getInstance()->delete(PriceHistory::TABLE, 'id_product = ' . (int) $product->id);
        $now = new \DateTimeImmutable();
        // The price went down for a week, came back and only then was reduced: the lowest one is not the crossed-out one.
        $history->record((int) $product->id, $gross, $now->modify('-60 days'));
        $history->record((int) $product->id, $promotion['earlier_price'], $now->modify('-20 days'));
        $history->record((int) $product->id, $gross, $now->modify('-13 days'));
        $history->record((int) $product->id, $promotion['price'], $now->modify('-5 days'));
    }

    /** @param array{price: float, from_quantity: int, reduction?: float} $terms */
    private function add(\Product $product, array $terms): void
    {
        $specificPrice = new \SpecificPrice();
        $specificPrice->id_product = (int) $product->id;
        $specificPrice->id_shop = 0;
        $specificPrice->id_currency = 0;
        $specificPrice->id_country = 0;
        $specificPrice->id_group = 0;
        $specificPrice->id_customer = 0;
        $specificPrice->price = $terms['price'];
        $specificPrice->from_quantity = $terms['from_quantity'];
        $specificPrice->reduction = $terms['reduction'] ?? 0;
        $specificPrice->reduction_tax = 1;
        $specificPrice->reduction_type = 'amount';
        $specificPrice->from = '0000-00-00 00:00:00';
        $specificPrice->to = '0000-00-00 00:00:00';
        if (!$specificPrice->add()) {
            throw new \RuntimeException('Cannot add a price of ' . $product->reference);
        }
    }
}
