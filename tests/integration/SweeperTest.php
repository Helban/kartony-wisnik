<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use KartonyWisnik\DemoGuard\DemoCompany;
use KartonyWisnik\DemoGuard\Sweeper;
use KartonyWisnik\LockerDelivery\Choice;
use KartonyWisnik\LockerDelivery\Points;
use KartonyWisnik\SandboxBlik\Payments;
use PHPUnit\Framework\TestCase;

/** Places a real order as a company, makes it a day and an hour old, sweeps, and looks for leftovers in every table. */
final class SweeperTest extends TestCase
{
    public function testNothingOfADayOldOrderIsLeftAndTheFreshOneStays(): void
    {
        $prices = $this->rows('specific_price');
        $old = $this->placeOrder();
        $fresh = $this->placeOrder();
        $this->makeOld(['customer' => $old['id_customer'], 'orders' => $old['id_order'], 'cart' => $old['id_cart']]);
        self::assertNotSame([], $this->leftovers($old), 'the search for leftovers finds nothing even before the sweep');

        (new Sweeper())->sweep();

        self::assertSame([], $this->leftovers($old));
        self::assertGreaterThan(100, $prices);
        self::assertSame($prices, $this->rows('specific_price'), 'prices for everybody carry the number 0 of a customer and stay');
        self::assertTrue(\Validate::isLoadedObject(new \Order($fresh['id_order'])));
        self::assertTrue(\Validate::isLoadedObject(new \Customer($fresh['id_customer'])));
    }

    public function testWhatAStrangerLeavesGoesToo(): void
    {
        $guest = new \Guest();
        $guest->add();
        $cart = new \Cart();
        $cart->id_currency = 1;
        $cart->id_lang = 1;
        $cart->id_guest = (int) $guest->id;
        $cart->add();
        $thread = new \CustomerThread();
        $thread->id_shop = 1;
        $thread->id_lang = 1;
        $thread->id_contact = 1;
        $thread->email = 'stranger@example.com';
        $thread->token = 'abcdefghijkl';
        $thread->add();
        $message = new \CustomerMessage();
        $message->id_customer_thread = (int) $thread->id;
        $message->message = 'Do you have a carton for a bicycle?';
        $message->add();
        $this->makeOld(['cart' => (int) $cart->id, 'customer_thread' => (int) $thread->id]);

        (new Sweeper())->sweep();

        foreach ([$guest, $cart, $thread, $message] as $left) {
            self::assertFalse(\Validate::isLoadedObject(new $left((int) $left->id)), $left::class);
        }
    }

    public function testAnOrderLeavesTheShelvesFull(): void
    {
        $productId = (int) \Configuration::get('CARTONFINDER_TAPE_PRODUCT');
        \StockAvailable::setQuantity($productId, 0, 300);

        $this->placeOrder();

        self::assertSame('5000', (string) \Db::getInstance()->getValue('SELECT quantity FROM ' . _DB_PREFIX_ . "stock_available WHERE id_product = $productId", false));
    }

    /** @param array<string, int> $numbers by table */
    private function makeOld(array $numbers): void
    {
        foreach ($numbers as $table => $number) {
            $key = $table === 'orders' ? 'id_order' : "id_$table";
            \Db::getInstance()->update($table, array_fill_keys(['date_add', 'date_upd'], date('Y-m-d H:i:s', strtotime('-25 hours'))), "$key = $number");
        }
    }

    private function rows(string $table): int
    {
        return (int) \Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . $table, false);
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
        $cart->updateQty(100, (int) \Configuration::get('CARTONFINDER_TAPE_PRODUCT'));
        $cart->setDeliveryOption([$addressId => array_key_first($cart->getDeliveryOptionList()[$addressId])]);
        $cart->update();
        (new Choice())->save((int) $cart->id, array_values(Points::ofShop()->byCity())[0][0]['code']);

        $isBlik = \Module::isInstalled('sandboxblik');
        $module = \Module::getInstanceByName($isBlik ? 'sandboxblik' : 'sandboxcard');
        $state = $isBlik ? Payments::waitingOrderState() : (int) \Configuration::get('PS_OS_PAYMENT');
        $module->validateOrder((int) $cart->id, $state, $cart->getOrderTotal(), $module->displayName, null, [], null, false, $customer->secure_key);
        if ($isBlik) {
            (new Payments())->remember((int) $module->currentOrder, 'pi_test');
        }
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
