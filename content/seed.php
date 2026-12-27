<?php

/**
 * Fills a shop with the content of one edition: settings, categories, products, prices, filters and pages. "pl" is Kartony
 * Wiśnik, "en" is Cherrybarrow Boxes. Run it from the root of PrestaShop. Run again, it brings everything back to what the
 * files say.
 *
 *     php /repo/content/seed.php [pl|en]
 */

declare(strict_types=1);

use KartonyWisnik\CartonFinder\CartonFeatures;
use KartonyWisnik\CartonFinder\ExtraProduct;
use KartonyWisnik\CartonFinder\SettingsForm;
use KartonyWisnik\Content\AddressSeeder;
use KartonyWisnik\Content\Catalogue;
use KartonyWisnik\Content\CategorySeeder;
use KartonyWisnik\Content\DeliverySeeder;
use KartonyWisnik\Content\Edition;
use KartonyWisnik\Content\FeatureBook;
use KartonyWisnik\Content\FilterSeeder;
use KartonyWisnik\Content\HomePageSeeder;
use KartonyWisnik\Content\PageSeeder;
use KartonyWisnik\Content\PriceSeeder;
use KartonyWisnik\Content\ProductSeeder;
use KartonyWisnik\Content\ShopSettings;
use KartonyWisnik\Content\Vat;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require getcwd() . '/config/config.inc.php';
foreach (['businessaccounts', 'cartonfinder', 'lockerdelivery', 'pricenotes'] as $module) {
    require_once _PS_MODULE_DIR_ . $module . '/vendor/autoload.php';
}
spl_autoload_register(static function (string $class): void {
    $prefix = 'KartonyWisnik\\Content\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/src/' . substr($class, strlen($prefix)) . '.php';
    }
});

if (!isset($kernel)) {
    $kernelClass = class_exists(AdminKernel::class) ? AdminKernel::class : 'AppKernel'; // the one of 8.2
    $kernel = new $kernelClass('prod', false);
    $kernel->boot();
}
$context = Context::getContext();
$context->employee = new Employee(1);
Shop::setContext(Shop::CONTEXT_SHOP, (int) Configuration::get('PS_SHOP_DEFAULT'));

$edition = new Edition(__DIR__ . '/' . basename($argv[1] ?? 'pl'));
$facts = $edition->facts;
$catalogue = new Catalogue($edition->path('data'));
$language = (new ShopSettings($edition))->apply();
$context->language = $language;
$vat = new Vat($facts['vat_percent']);

$features = new FeatureBook($language);
Configuration::updateValue(CartonFeatures::INSIDE, $features->featureId($facts['features']['inside']));
Configuration::updateValue(CartonFeatures::OUTSIDE, $features->featureId($facts['features']['outside']));
Configuration::updateValue(CartonFeatures::LOCKER, $features->featureId($facts['features']['locker']));
Configuration::updateValue('WISNIK_RANGE_FEATURE', $features->featureId($facts['features']['range']));
$categories = (new CategorySeeder($language))->seed($catalogue->categories());
$products = new ProductSeeder($language, $vat, $features, $categories, __DIR__ . '/photos');
$prices = new PriceSeeder($vat);
$seeded = [];
foreach ($catalogue->products() as $row) {
    $product = $products->seed($row, $catalogue->familyDescription($row['family']));
    Module::getInstanceByName('cartonfinder')->refreshLocker((int) $product->id);
    $prices->seed($product, $row, $catalogue->category($row['category']));
    $seeded[] = [$product, $catalogue->category($row['category'])['goes_with']];
}
foreach ($seeded as [$product, $references]) {
    $products->recommend($product, $references);
}
foreach (['tape' => ExtraProduct::Tape, 'filler' => ExtraProduct::Filler] as $kind => $extra) {
    $extra->save((int) Product::getIdByReference($facts['extras'][$kind]['reference']), $facts['extras'][$kind]['holds']);
}
(new FilterSeeder($features))->seed($catalogue->categories(), $categories);
(new DeliverySeeder($language, $vat))->seed($edition->path('data/deliveries.json'));
(new AddressSeeder($language))->seed($facts['module_pages']);
$pages = (new PageSeeder($language, $facts['pages'], $facts['consent']))->seed($edition->path('pages'));
Configuration::updateValue(SettingsForm::HELP_ADDRESS, parse_url((new Link())->getCMSLink($pages[$facts['pages']['measuring']]), PHP_URL_PATH));
(new HomePageSeeder($language, $edition))->seed($categories, $pages);
Search::indexation(true);
Tools::clearAllCache();
Media::clearCache();

printf("%d products in %d categories, %d pages\n", count($catalogue->products()), count($categories), count($pages));
