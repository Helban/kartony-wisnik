<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use KartonyWisnik\DemoGuard\DemoCompany;
use KartonyWisnik\DemoGuard\Sweeper;
use KartonyWisnik\LockerDelivery\Choice;
use KartonyWisnik\SandboxBlik\Payments;
use PHPUnit\Framework\TestCase;

/** Places a real order as a company, makes it a day and an hour old, sweeps, and looks for leftovers in every table. */
final class SweeperTest extends TestCase
{
    public function testNothingOfADayOldOrderIsLeftAndTheFreshOneStays(): void
    {
        $old = $this->placeOrder();
        $fresh = $this->placeOrder();
        foreach (['customer' => 'id_customer', 'orders' => 'id_order', 'cart' => 'id_cart'] as $table => $key) {
            $dates = $table === 'cart' || $table === 'orders' || $table === 'customer' ? ['date_add', 'date_upd'] : ['date_add'];
            \Db::getInstance()->update($table, array_fill_keys($dates, date('Y-m-d H:i:s', strtotime('-25 hours'))), "$key = " . $old[$key]);
        }
        self::assertNotSame([], $this->leftovers($old), 'the search for leftovers finds nothing even before the sweep');

        (new Sweeper())->sweep();

        self::assertSame([], $this->leftovers($old));
        self::assertTrue(\Validate::isLoadedObject(new \Order($fresh['id_order'])));
        self::assertTrue(\Validate::isLoadedObject(new \Customer($fresh['id_customer'])));
    }

    public function testShelvesAreFullAgain(): void
    {
        $productId = (int) \Product::getIdByReference('KK-302015');
        \StockAvailable::setQuantity($productId, 0, 3);

        (new Sweeper())->restock(5000);

        self::assertSame('5000', (string) \Db::getInstance()->getValue('SELECT quantity FROM ' . _DB_PREFIX_ . "stock_available WHERE id_product = $productId", false));
    }

    public function testPricesForEverybodySurvive(): void
    {
        $prices = 'SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'specific_price';
        $before = (int) \Db::getInstance()->getValue($prices, false);

        (new Sweeper())->sweep();

        self::assertGreaterThan(100, $before);
        self::assertSame($before, (int) \Db::getInstance()->getValue($prices, false));
    }

    /** @return array{id_customer: int, id_order: int, id_cart: int, reference: string} */
    private function placeOrder(): array
    {
        $context = \Context::getContext();
        $context->customer = new \Customer();
        $context->cart = new \Cart();
        (new DemoCompany())->open($context);
        $customer = $context->customer;
        $addressId = (int) \Address::getFirstCustomerAddressId((int) $customer->id);

        $cart = new \Cart();
        $cart->id_customer = (int) $customer->id;
        $cart->id_currency = (int) $context->currency->id;
        $cart->id_lang = (int) $context->language->id;
        $cart->id_address_delivery = $addressId;
        $cart->id_address_invoice = $addressId;
        $cart->secure_key = $customer->secure_key;
        $cart->add();
        $context->cart = $cart;
        $cart->updateQty(100, (int) \Product::getIdByReference('KK-302015'));
        $cart->setDeliveryOption([$addressId => array_key_first($cart->getDeliveryOptionList()[$addressId])]);
        $cart->update();
        (new Choice())->save((int) $cart->id, 'POKAZ-LOD01');

        $module = \Module::getInstanceByName('sandboxblik');
        $module->validateOrder((int) $cart->id, Payments::waitingOrderState(), $cart->getOrderTotal(), 'BLIK', null, [], null, false, $customer->secure_key);
        (new Payments())->remember((int) $module->currentOrder, 'pi_test');
        $order = new \Order((int) $module->currentOrder);

        return ['id_customer' => (int) $customer->id, 'id_order' => (int) $order->id, 'id_cart' => (int) $cart->id, 'reference' => $order->reference];
    }

    /**
     * @param array{id_customer: int, id_order: int, id_cart: int, reference: string} $order
     *
     * @return list<string> "table (rows)"
     */
    private function leftovers(array $order): array
    {
        $db = \Db::getInstance();
        $found = [];
        foreach (['id_customer', 'id_order', 'id_cart'] as $column) {
            $tables = $db->executeS("SELECT TABLE_NAME AS name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = '$column'", true, false);
            foreach ($tables as $table) {
                $rows = (int) $db->getValue("SELECT COUNT(*) FROM `{$table['name']}` WHERE `$column` = " . $order[$column], false);
                if ($rows) {
                    $found[] = "{$table['name']} ($rows)";
                }
            }
        }
        $payments = (int) $db->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . "order_payment WHERE order_reference = '" . pSQL($order['reference']) . "'", false);
        $orphans = (int) $db->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'order_detail_tax t LEFT JOIN ' . _DB_PREFIX_ . 'order_detail d USING (id_order_detail) WHERE d.id_order_detail IS NULL', false);

        return [...$found, ...($payments ? ["order_payment ($payments)"] : []), ...($orphans ? ["order_detail_tax ($orphans)"] : [])];
    }
}
