<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** What the table on the home page needs, with everything already formatted for the customer. */
final class TablePresenter
{
    /** @param \Closure(?Locker): string $lockerLabel */
    public function __construct(private readonly \Context $context, private readonly \Closure $lockerLabel)
    {
    }

    /**
     * @param list<Carton> $cartons
     *
     * @return array<string, mixed>
     */
    public function present(array $cartons): array
    {
        $quantities = $this->quantities($cartons);

        return [
            'quantities' => $quantities,
            // The second step is the first one that lowers the price.
            'order_quantity' => $quantities[1] ?? 1,
            'lockers' => array_map(
                fn (Locker $locker): array => ['size' => $locker->value, 'label' => ($this->lockerLabel)($locker)],
                Locker::cases(),
            ),
            'cartons' => array_map(fn (Carton $carton): array => [
                'id' => $carton->productId,
                'url' => $carton->url,
                'inside' => $carton->inside->label($this->context->language->locale),
                'outside' => $carton->outside->label($this->context->language->locale),
                'locker' => $carton->locker()?->value,
                'locker_label' => ($this->lockerLabel)($carton->locker()),
                'drawing' => CartonDrawing::of($carton->inside),
                'prices' => array_map(fn (int $quantity): string => $this->money(PriceLadder::step($carton->ladder, $quantity)), $quantities),
            ], $cartons),
        ];
    }

    /**
     * @param list<Carton> $cartons
     *
     * @return list<int>
     */
    private function quantities(array $cartons): array
    {
        $quantities = [];
        foreach ($cartons as $carton) {
            $quantities = [...$quantities, ...array_column($carton->ladder, 'from')];
        }
        $quantities = array_unique($quantities);
        sort($quantities);

        return $quantities;
    }

    private function money(float $amount): string
    {
        return $this->context->getCurrentLocale()->formatPrice($amount, $this->context->currency->iso_code);
    }
}
