<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** Turns references with quantities into products the customer can buy, and puts them into the cart. */
final class QuickOrder
{
    public function __construct(private readonly \Context $context)
    {
    }

    /**
     * @param array<string, int> $quantities by reference
     *
     * @return list<array{reference: string, quantity: int, problem: ?OrderProblem, product: ?array{id: int, combination: int, name: string, url: string, price: float, in_stock: int}}>
     */
    public function match(array $quantities): array
    {
        $found = $this->productsByReference(array_map(strval(...), array_keys($quantities)));
        $rows = [];
        foreach ($quantities as $reference => $quantity) {
            $product = $found[mb_strtoupper((string) $reference)] ?? null;
            $match = $product ? $this->describe($product, $quantity) : null;
            $rows[] = [
                'reference' => (string) $reference,
                'quantity' => $quantity,
                'problem' => $match ? $this->problemWith($match, $quantity) : OrderProblem::Unknown,
                'product' => $match,
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, int> $quantities by reference
     *
     * @return list<string> references the cart refused
     */
    public function addToCart(array $quantities): array
    {
        $cart = $this->context->cart;
        $refused = [];
        foreach ($this->match($quantities) as $row) {
            if ($row['problem'] || !$row['product']) {
                $refused[] = $row['reference'];
                continue;
            }
            if (!$cart->id) {
                $cart->add();
                $this->context->cookie->__set('id_cart', (int) $cart->id);
            }
            if ($cart->updateQty($row['quantity'], $row['product']['id'], $row['product']['combination'], false, 'up') !== true) {
                $refused[] = $row['reference'];
            }
        }

        return $refused;
    }

    /**
     * @param list<string> $references
     *
     * @return array<string, array{id_product: string, id_product_attribute: string}>
     */
    private function productsByReference(array $references): array
    {
        if (!$references) {
            return [];
        }
        $wanted = implode("', '", array_map(pSQL(...), $references));
        $shopId = (int) $this->context->shop->id;
        $rows = \Db::getInstance()->executeS(
            'SELECT p.reference, p.id_product, 0 AS id_product_attribute
             FROM `' . _DB_PREFIX_ . 'product` p
             INNER JOIN `' . _DB_PREFIX_ . "product_shop` s ON s.id_product = p.id_product AND s.id_shop = $shopId AND s.active = 1 AND s.available_for_order = 1
             WHERE p.reference IN ('$wanted')
             UNION ALL
             SELECT a.reference, a.id_product, a.id_product_attribute
             FROM `" . _DB_PREFIX_ . 'product_attribute` a
             INNER JOIN `' . _DB_PREFIX_ . "product_shop` s ON s.id_product = a.id_product AND s.id_shop = $shopId AND s.active = 1 AND s.available_for_order = 1
             WHERE a.reference IN ('$wanted')"
        ) ?: [];
        $found = [];
        foreach ($rows as $row) {
            $found[mb_strtoupper($row['reference'])] ??= $row;
        }

        return $found;
    }

    /**
     * @param array{id_product: string, id_product_attribute: string} $row
     *
     * @return array{id: int, combination: int, name: string, url: string, price: float, in_stock: int}
     */
    private function describe(array $row, int $quantity): array
    {
        $productId = (int) $row['id_product'];
        $combinationId = (int) $row['id_product_attribute'];
        $withTax = \Product::getTaxCalculationMethod((int) $this->context->customer->id) !== PS_TAX_EXC;
        $canOversell = \Product::isAvailableWhenOutOfStock(\StockAvailable::outOfStock($productId));

        return [
            'id' => $productId,
            'combination' => $combinationId,
            'name' => \Product::getProductName($productId, $combinationId, (int) $this->context->language->id),
            'url' => $this->context->link->getProductLink($productId, null, null, null, null, null, $combinationId),
            'price' => (float) \Product::getPriceStatic($productId, $withTax, $combinationId, 2, null, false, true, $quantity),
            'in_stock' => $canOversell ? PHP_INT_MAX : \StockAvailable::getQuantityAvailableByProduct($productId, $combinationId) - $this->alreadyInCart($productId, $combinationId),
        ];
    }

    private function alreadyInCart(int $productId, int $combinationId): int
    {
        $cart = $this->context->cart;

        return $cart->id ? (int) $cart->getProductQuantity($productId, $combinationId)['quantity'] : 0;
    }

    /** @param array{in_stock: int} $product */
    private function problemWith(array $product, int $quantity): ?OrderProblem
    {
        return $product['in_stock'] < $quantity ? OrderProblem::TooFew : null;
    }
}
