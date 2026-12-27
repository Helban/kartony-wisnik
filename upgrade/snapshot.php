<?php

/**
 * What an update must not change: rows of every table that holds the shop's data, the content of the columns that matter
 * most, and the price of every product for a visitor and for a company at every step. Run before and after, then compare
 * the two files.
 *
 *     php /repo/upgrade/snapshot.php > before.txt
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require getcwd() . '/config/config.inc.php';

const TABLES = [
    'address', 'businessaccounts_application', 'carrier', 'cart', 'category', 'category_product', 'cms', 'customer',
    'customer_group', 'feature', 'feature_product', 'feature_value', 'image', 'link_block', 'lockerdelivery_choice',
    'order_detail', 'orders', 'pricenotes_history', 'product', 'sandboxblik_payment', 'specific_price', 'stock_available',
];
/** Columns whose content is compared, by table. */
const CONTENT = [
    'address' => 'id_customer, firstname, lastname, address1, postcode, city, phone, vat_number',
    'businessaccounts_application' => 'id_customer, tax_number, company, status, date_add',
    'category_lang' => 'id_category, name, description, link_rewrite',
    'cms_lang' => 'id_cms, meta_title, link_rewrite, content',
    'customer' => 'email, passwd, firstname, lastname, company, id_default_group, secure_key',
    'feature_product' => 'id_feature, id_product, id_feature_value',
    'feature_value_lang' => 'id_feature_value, value',
    'image' => 'id_image, id_product, cover',
    'order_detail' => 'id_order, product_reference, product_quantity, unit_price_tax_incl',
    'orders' => 'reference, id_customer, id_carrier, current_state, total_paid, secure_key',
    'pricenotes_history' => 'id_product, shown_from, price',
    'product' => 'reference, price, weight, width, height, depth, id_category_default, active',
    'product_lang' => 'id_product, name, description, description_short, link_rewrite',
    'specific_price' => 'id_product, id_group, from_quantity, price, reduction, reduction_type',
];
const QUANTITIES = [1, 6, 25, 100, 300];

$db = Db::getInstance();
foreach (TABLES as $table) {
    printf("rows %s %d\n", $table, $db->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . $table, false));
}
foreach (CONTENT as $table => $columns) {
    $rows = $db->executeS("SELECT $columns FROM " . _DB_PREFIX_ . "$table ORDER BY $columns", true, false);
    // PrestaShop 8 gives numbers from the database as strings, 9.2 as numbers.
    $texts = array_map(static fn (array $row): array => array_map(strval(...), $row), $rows);
    printf("content %s %d %s\n", $table, count($rows), hash('sha256', serialize($texts)));
}

$context = Context::getContext();
$context->currency = Currency::getDefaultCurrency();
$context->country = new Country((int) Configuration::get('PS_COUNTRY_DEFAULT'));
$groups = ['visitor' => (int) Configuration::get('PS_UNIDENTIFIED_GROUP'), 'company' => (int) Configuration::get('BUSINESSACCOUNTS_GROUP')];
foreach ($db->executeS('SELECT id_product, reference FROM ' . _DB_PREFIX_ . 'product ORDER BY reference') as $product) {
    foreach ($groups as $who => $groupId) {
        $prices = array_map(static function (int $quantity) use ($product, $groupId, $context): string {
            $details = null;

            return number_format((float) Product::priceCalculation(
                (int) $context->shop->id,
                (int) $product['id_product'],
                0,
                (int) $context->country->id,
                0,
                '',
                (int) $context->currency->id,
                $groupId,
                $quantity,
                $groupId === (int) Configuration::get('PS_UNIDENTIFIED_GROUP'),
                2,
                false,
                true,
                true,
                $details,
                true,
            ), 2);
        }, QUANTITIES);
        printf("price %s %s %s\n", $product['reference'], $who, implode(' ', $prices));
    }
}
foreach (['BUSINESSACCOUNTS_GROUP', 'CARTONFINDER_TAPE_PRODUCT', 'CARTONFINDER_FEATURE_OUTSIDE', 'PS_LOGO', 'PS_CURRENCY_DEFAULT'] as $setting) {
    printf("setting %s %s\n", $setting, Configuration::get($setting));
}
