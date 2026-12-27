<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** What goes with the cartons: tape by the metre and filling by the litre, each a product chosen in the panel. */
enum ExtraProduct: string
{
    case Tape = 'TAPE';
    case Filler = 'FILLER';

    public static function removeSettings(): bool
    {
        $removed = true;
        foreach (self::cases() as $extra) {
            $removed = \Configuration::deleteByName($extra->productSetting()) && \Configuration::deleteByName($extra->contentSetting()) && $removed;
        }

        return $removed;
    }

    public function productSetting(): string
    {
        return 'CARTONFINDER_' . $this->value . '_PRODUCT';
    }

    /** Metres on a roll or litres in a bag. */
    public function contentSetting(): string
    {
        return 'CARTONFINDER_' . $this->value . '_HOLDS';
    }

    public function save(int $productId, float $holds): void
    {
        \Configuration::updateValue($this->productSetting(), $productId);
        \Configuration::updateValue($this->contentSetting(), $holds);
    }

    /** @return array{id: int, holds: float, ladder: list<array{from: int, price: float}>}|null null when none is on sale */
    public function present(PriceLadder $ladders): ?array
    {
        $productId = (int) \Configuration::get($this->productSetting());
        $holds = (float) \Configuration::get($this->contentSetting());
        $product = new \Product($productId);
        if ($holds <= 0 || !\Validate::isLoadedObject($product) || !$product->active || !$product->available_for_order) {
            return null;
        }

        return ['id' => $productId, 'holds' => $holds, 'ladder' => $ladders->of($productId)];
    }
}
