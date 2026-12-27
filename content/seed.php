<?php

/**
 * Fills a shop with the content of this directory: settings, categories, products, prices, filters and pages.
 * Run it from the root of PrestaShop. Run again, it brings everything back to what the files say.
 */

declare(strict_types=1);

use KartonyWisnik\CartonFinder\CartonFeatures;
use KartonyWisnik\CartonFinder\ExtraProduct;
use KartonyWisnik\CartonFinder\SettingsForm;
use KartonyWisnik\Content\AddressSeeder;
use KartonyWisnik\Content\Catalogue;
use KartonyWisnik\Content\CategorySeeder;
use KartonyWisnik\Content\DeliverySeeder;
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

$catalogue = new Catalogue(__DIR__ . '/data');
$language = (new ShopSettings(__DIR__ . '/brand'))->apply();
$context->language = $language;

$features = new FeatureBook($language);
Configuration::updateValue(CartonFeatures::INSIDE, $features->featureId('Wymiar w środku'));
Configuration::updateValue(CartonFeatures::OUTSIDE, $features->featureId('Wymiar z zewnątrz'));
Configuration::updateValue(CartonFeatures::LOCKER, $features->featureId('Najmniejsza skrytka paczkomatu'));
Configuration::updateValue('WISNIK_RANGE_FEATURE', $features->featureId('Najdłuższy bok'));
$categories = (new CategorySeeder($language))->seed($catalogue->categories());
$products = new ProductSeeder($language, Vat::rulesId(), $features, $categories, __DIR__ . '/photos');
$prices = new PriceSeeder();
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
ExtraProduct::Tape->save((int) Product::getIdByReference('TP-BR-50'), 66);
ExtraProduct::Filler->save((int) Product::getIdByReference('WP-NA-100'), 100);
(new FilterSeeder($features))->seed($catalogue->categories(), $categories);
(new DeliverySeeder($language, Vat::rulesId()))->seed(__DIR__ . '/data/deliveries.json');
(new AddressSeeder($language))->seed();
$pages = (new PageSeeder($language))->seed(__DIR__ . '/pages');
Configuration::updateValue(SettingsForm::HELP_ADDRESS, parse_url((new Link())->getCMSLink($pages['jak-zmierzyc']), PHP_URL_PATH));
(new HomePageSeeder($language, __DIR__ . '/home'))->seed($categories, $pages);
Search::indexation(true);
Tools::clearAllCache();
Media::clearCache();

printf("%d products in %d categories, %d pages\n", count($catalogue->products()), count($categories), count($pages));
