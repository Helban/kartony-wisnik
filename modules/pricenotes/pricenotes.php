<?php

declare(strict_types=1);

use KartonyWisnik\PriceNotes\PriceHistory;
use KartonyWisnik\PriceNotes\PriceTiers;
use PrestaShop\PrestaShop\Adapter\Presenter\AbstractLazyArray;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

/**
 * Adds two keys to every product a template gets: "price_tiers" (from, amount, price) and "lowest_price" (the lowest price of
 * the 30 days before a reduction, which European shops have to show next to it). The theme decides where they appear.
 */
class PriceNotes extends Module
{
    private const HOOKS = ['actionPresentProduct', 'actionPresentProductListing'];

    public function __construct()
    {
        $this->name = 'pricenotes';
        $this->tab = 'pricing_promotion';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Price notes', [], 'Modules.Pricenotes.Admin');
        $this->description = $this->trans('Price tiers in lists and the lowest price of the 30 days before a reduction.', [], 'Modules.Pricenotes.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install() && PriceHistory::createTable() && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return PriceHistory::dropTable() && parent::uninstall();
    }

    /** @param array{presentedProduct: AbstractLazyArray} $params */
    public function hookActionPresentProduct(array $params): void
    {
        $this->annotate($params['presentedProduct']);
    }

    /** @param array{presentedProduct: AbstractLazyArray} $params */
    public function hookActionPresentProductListing(array $params): void
    {
        $this->annotate($params['presentedProduct']);
    }

    private function annotate(AbstractLazyArray $product): void
    {
        $productId = (int) $product['id_product'];
        $minimalQuantity = max(1, (int) $product['minimal_quantity']);
        $prices = new PriceTiers($this->context);
        $tiers = array_map(
            fn (array $tier): array => ['from' => $tier['from'], 'amount' => $tier['price'], 'price' => $this->money($tier['price'])],
            $prices->forProduct($productId, $minimalQuantity),
        );
        $product['price_tiers'] = $tiers;
        $product['lowest_price'] = $this->lowestPrice($product, $productId, $prices->priceOf($productId, $minimalQuantity));
    }

    private function lowestPrice(AbstractLazyArray $product, int $productId, float $price): ?string
    {
        // The history is about the ordinary price: a signed-in customer may see one of their own.
        if ($this->context->customer->isLogged()) {
            return null;
        }
        $history = new PriceHistory();
        $history->recordIfChanged($productId, $price);
        $lowest = $product['has_discount'] ? $history->lowestBeforeReduction($productId) : null;

        return $lowest === null ? null : $this->money($lowest);
    }

    private function money(float $amount): string
    {
        return $this->context->getCurrentLocale()->formatPrice($amount, $this->context->currency->iso_code);
    }
}
