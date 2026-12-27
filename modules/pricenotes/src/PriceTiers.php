<?php

declare(strict_types=1);

namespace KartonyWisnik\PriceNotes;

/** Quantities from which a piece gets cheaper, the way the current customer sees them. */
final class PriceTiers
{
    public function __construct(private readonly \Context $context)
    {
    }

    /** @return list<array{from: int, price: float}> empty when the price does not depend on the quantity */
    public function forProduct(int $productId, int $minimalQuantity): array
    {
        $discounts = \SpecificPrice::getQuantityDiscounts(
            $productId,
            (int) $this->context->shop->id,
            (int) $this->context->currency->id,
            (int) $this->context->country->id,
            (int) $this->context->customer->id_default_group ?: (int) \Configuration::get('PS_UNIDENTIFIED_GROUP'),
            null,
            true,
            (int) $this->context->customer->id,
        );
        if (!$discounts) {
            return [];
        }

        $tiers = [];
        foreach ([$minimalQuantity, ...array_map(intval(...), array_column($discounts, 'from_quantity'))] as $quantity) {
            $price = $this->priceOf($productId, $quantity);
            if (!$tiers || $price < end($tiers)['price']) {
                $tiers[] = ['from' => $quantity, 'price' => $price];
            }
        }

        return $tiers;
    }

    public function priceOf(int $productId, int $quantity): float
    {
        $withTax = \Product::getTaxCalculationMethod((int) $this->context->customer->id) !== PS_TAX_EXC;

        return (float) \Product::getPriceStatic($productId, $withTax, null, 2, null, false, true, $quantity);
    }
}
