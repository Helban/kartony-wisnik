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
    /** The note is a rule of the European Union. A shop elsewhere turns it off. */
    public const LOWEST_PRICE = 'PRICENOTES_LOWEST_PRICE';
    private const HOOKS = ['actionPresentProduct', 'actionPresentProductListing', 'actionObjectProductAddAfter'];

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
        return parent::install() && Configuration::updateValue(self::LOWEST_PRICE, 1) && PriceHistory::createTable() && $this->registerHook(self::HOOKS) && $this->recordPresentPrices();
    }

    public function uninstall(): bool
    {
        return Configuration::deleteByName(self::LOWEST_PRICE) && PriceHistory::dropTable() && parent::uninstall();
    }

    /** @param array{object: Product} $params */
    public function hookActionObjectProductAddAfter(array $params): void
    {
        $this->recordPrice((int) $params['object']->id);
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

    /** A promotion may start on a product nobody has opened yet, so the first price is written down here. */
    private function recordPresentPrices(): bool
    {
        // One price at a time: a few minutes for 100 000 products, move it to a queue above that.
        foreach (Db::getInstance()->executeS('SELECT id_product FROM ' . _DB_PREFIX_ . 'product WHERE active = 1') ?: [] as $row) {
            $this->recordPrice((int) $row['id_product']);
        }

        return true;
    }

    private function recordPrice(int $productId): void
    {
        (new PriceHistory())->recordIfChanged($productId, (float) Product::getPriceStatic($productId, true, null, 2));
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
        $history = new PriceHistory();
        if (!$this->context->customer->isLogged()) {
            $history->recordIfChanged($productId, $price);
        }
        // The history is about the ordinary price. A customer with a price of their own gets no note about it.
        // Only a zero turns the note off: a shop that has just got this version has no setting yet.
        $isNoted = $product['has_discount'] && (string) Configuration::get(self::LOWEST_PRICE) !== '0';
        $lowest = $isNoted && $history->isLatest($productId, $price) ? $history->lowestBeforeReduction($productId) : null;

        return $lowest === null ? null : $this->money($lowest);
    }

    private function money(float $amount): string
    {
        return $this->context->getCurrentLocale()->formatPrice($amount, $this->context->currency->iso_code);
    }
}
