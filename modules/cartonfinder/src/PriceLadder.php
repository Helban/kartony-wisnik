<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** The price of one piece from each quantity at which it changes, for the customer who is looking. */
final class PriceLadder
{
    public function __construct(private readonly \Context $context)
    {
    }

    /** @return list<array{from: int, price: float}> */
    public function of(int $productId): array
    {
        $discounts = \SpecificPrice::getQuantityDiscounts(
            $productId,
            (int) $this->context->shop->id,
            (int) $this->context->currency->id,
            (int) $this->context->country->id,
            (int) \Group::getCurrent()->id,
            null,
            true,
            (int) $this->context->customer->id,
        );
        $quantities = array_unique([1, ...array_map(intval(...), array_column($discounts, 'from_quantity'))]);

        return array_map(
            fn (int $quantity): array => ['from' => $quantity, 'price' => $this->priceAt($productId, $quantity)],
            array_values($quantities),
        );
    }

    /** A company sees prices without VAT. */
    public function isNet(): bool
    {
        return \Product::getTaxCalculationMethod((int) $this->context->customer->id) === PS_TAX_EXC;
    }

    /** @param list<array{from: int, price: float}> $ladder */
    public static function step(array $ladder, int $quantity): float
    {
        $price = $ladder[0]['price'];
        foreach ($ladder as $step) {
            if ($step['from'] <= $quantity) {
                $price = $step['price'];
            }
        }

        return $price;
    }

    private function priceAt(int $productId, int $quantity): float
    {
        return (float) \Product::getPriceStatic($productId, !$this->isNet(), null, 2, null, false, true, $quantity);
    }
}
