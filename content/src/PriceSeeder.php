<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

use KartonyWisnik\BusinessAccounts\CompanyGroup;
use KartonyWisnik\PriceNotes\PriceHistory;

/**
 * @phpstan-import-type CategoryRow from Catalogue
 * @phpstan-import-type ProductRow from Catalogue
 */
final class PriceSeeder
{
    private const VAT = 1.23;
    private const USE_BASE_PRICE = -1;
    private const EVERY_GROUP = 0;
    private const COMPANY_DISCOUNT = 0.92;
    private const COMPANY_LAST_STEP = 0.94;
    private const LONG_AGO = 0.85;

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
        $shownPrices = isset($row['promotion']) ? array_replace($row['prices'], [$row['promotion']['price']]) : $row['prices'];
        $this->addCompanyPrices($product, $shownPrices, $category);
        if (isset($row['promotion'])) {
            $this->promote($product, $row['prices'][0], $row['promotion']);
        }
    }

    /**
     * Companies pay less than others at every step, promotions included, and have one step more. Their prices are net, in
     * whole groszes.
     *
     * @param list<float> $grossPrices
     * @param CategoryRow $category
     */
    private function addCompanyPrices(\Product $product, array $grossPrices, array $category): void
    {
        $prices = array_map(static fn (float $gross): float => round($gross / self::VAT * self::COMPANY_DISCOUNT, 2), $grossPrices);
        $prices[] = round(end($prices) * self::COMPANY_LAST_STEP, 2);
        $quantities = [...$category['tiers'], $category['company_tier']];
        foreach ($prices as $step => $net) {
            $this->add($product, ['price' => $net, 'from_quantity' => $quantities[$step], 'group' => CompanyGroup::id()]);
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
        // It was cheaper within the 30 days before the reduction, so the lowest price is not the crossed-out one, and
        // cheaper still before them, which no longer counts.
        $history->record((int) $product->id, $gross, $now->modify('-60 days'));
        $history->record((int) $product->id, round($promotion['price'] * self::LONG_AGO, 2), $now->modify('-55 days'));
        $history->record((int) $product->id, $gross, $now->modify('-48 days'));
        $history->record((int) $product->id, $promotion['earlier_price'], $now->modify('-20 days'));
        $history->record((int) $product->id, $gross, $now->modify('-13 days'));
        $history->record((int) $product->id, $promotion['price'], $now->modify('-5 days'));
    }

    /** @param array{price: float, from_quantity: int, reduction?: float, group?: int} $terms */
    private function add(\Product $product, array $terms): void
    {
        $specificPrice = new \SpecificPrice();
        $specificPrice->id_product = (int) $product->id;
        $specificPrice->id_shop = 0;
        $specificPrice->id_currency = 0;
        $specificPrice->id_country = 0;
        $specificPrice->id_group = $terms['group'] ?? self::EVERY_GROUP;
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
