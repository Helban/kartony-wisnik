<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** Country, money, language and the settings the shop depends on. */
final class ShopSettings
{
    private const CONFIGURATION = [
        'PS_SHOP_NAME' => 'Kartony Wiśnik',
        'PS_SHOP_EMAIL' => 'sklep@example.com',
        'PS_SHOP_PHONE' => '',
        'PS_SHOP_ADDR1' => '',
        'PS_SHOP_CITY' => '',
        'PS_SHOP_CODE' => '',
        'PS_REWRITING_SETTINGS' => 1,
        'PS_IMAGE_FORMAT' => 'jpg,webp',
        'PS_IMAGE_QUALITY' => 'jpg',
        'PS_WEBP_QUALITY' => 82,
        // The column of the price table shows the price of a piece, not the discount.
        'PS_DISPLAY_DISCOUNT_PRICE' => 1,
        // Sizes such as "40" are the words customers search for here.
        'PS_SEARCH_MINWORDLEN' => 2,
        'PS_SEARCH_WEIGHT_TAG' => 8,
        'PS_PRODUCTS_PER_PAGE' => 24,
        'PS_PRODUCTS_ORDER_BY' => 4,
        'PS_PRODUCTS_ORDER_WAY' => 0,
        'PS_GUEST_CHECKOUT_ENABLED' => 1,
        'PS_DISPLAY_QTIES' => 0,
        'PS_LAST_QTIES' => 0,
        'PS_LABEL_IN_STOCK_PRODUCTS' => 'W magazynie',
        'PS_DISPLAY_SUPPLIERS' => 0,
        'PS_DISPLAY_MANUFACTURERS' => 0,
        'PS_QUICK_VIEW' => 0,
        'PS_NB_DAYS_NEW_PRODUCT' => 0,
        'PS_ONE_PAGE_CHECKOUT_ENABLED' => 1,
        'PS_SHIPPING_HANDLING' => 0,
        'PS_INVOICE' => 0,
        'PS_CUSTOMER_OPTIN' => 0,
        'PS_CUSTOMER_SERVICE_FILE_UPLOAD' => 0,
        // PrestaShop's own switch: no mail leaves a demo shop.
        'PS_MAIL_METHOD' => \Mail::METHOD_DISABLE,
        // Guessing gives two dozen products for a word this shop has never heard of.
        'PS_SEARCH_FUZZY' => 0,
    ];
    /** Hummingbird installs more modules than this shop needs. */
    private const CORE_MODULES = [
        'contactform', 'gsitemap', 'ps_customersignin', 'ps_customtext', 'ps_dataprivacy', 'ps_facetedsearch', 'ps_linklist',
        'ps_mainmenu', 'ps_onepagecheckout', 'ps_searchbar', 'ps_shoppingcart',
    ];
    private const HOME_TITLE = 'Kartony Wiśnik: dobierz karton do swojej rzeczy';
    private const HOME_DESCRIPTION = 'Wpisz wymiary swojej rzeczy, a sklep pokaże pasujący karton i skrytkę paczkomatu. Sklep pokazowy na PrestaShop, niczego nie wysyła.';
    private const OWN_AUTHOR = 'helban.dev';
    private const ADDRESS_FORMAT = "firstname lastname\ncompany\nvat_number\naddress1\npostcode city\nCountry:name\nphone";
    private const TRANSLATED = ['PS_LABEL_IN_STOCK_PRODUCTS'];

    public function __construct(private readonly string $brandDirectory)
    {
    }

    public function apply(): \Language
    {
        $language = new \Language((int) \Language::getIdByIso('pl'));
        if (!\Validate::isLoadedObject($language)) {
            throw new \RuntimeException('Install the shop in Polish first');
        }
        \Configuration::updateValue('PS_LANG_DEFAULT', (int) $language->id);
        $this->removeOtherModules();
        $this->keepOnlyLanguage((int) $language->id);
        $this->sellInPoland();
        foreach (self::CONFIGURATION as $name => $setting) {
            \Configuration::updateValue($name, in_array($name, self::TRANSLATED, true) ? [$language->id => $setting] : $setting);
        }
        $this->placeBrandFiles();
        $this->describeHomePage((int) $language->id);

        return $language;
    }

    private function removeOtherModules(): void
    {
        foreach (\Module::getModulesInstalled() as $row) {
            $module = \Module::getInstanceByName($row['name']);
            if ($module && $module->author !== self::OWN_AUTHOR && !in_array($row['name'], self::CORE_MODULES, true)) {
                $module->uninstall();
            }
        }
        // Without this the modules just removed would still be called while the products are being saved.
        \Cache::clean('hook*');
    }

    private function keepOnlyLanguage(int $languageId): void
    {
        foreach (\Language::getLanguages(false) as $row) {
            if ((int) $row['id_lang'] !== $languageId) {
                (new \Language((int) $row['id_lang']))->delete();
            }
        }
    }

    private function describeHomePage(int $languageId): void
    {
        $home = new \Meta((int) \Meta::getMetaByPage('index', $languageId)['id_meta']);
        $home->title = [$languageId => self::HOME_TITLE];
        $home->description = [$languageId => self::HOME_DESCRIPTION];
        $home->save();
    }

    private function sellInPoland(): void
    {
        if (!\Currency::getIdByIsoCode('PLN')) {
            $pack = (string) file_get_contents(_PS_ROOT_DIR_ . '/localization/pl.xml');
            (new \LocalizationPack())->loadLocalisationPack($pack, [], false, 'PL');
        }
        $zloty = (int) \Currency::getIdByIsoCode('PLN');
        if (!$zloty) {
            throw new \RuntimeException('The Polish localisation pack did not bring the currency');
        }
        \Configuration::updateValue('PS_CURRENCY_DEFAULT', $zloty);
        foreach (\Currency::getCurrencies(false, false) as $currency) {
            if ((int) $currency['id_currency'] !== $zloty) {
                (new \Currency((int) $currency['id_currency']))->delete();
            }
        }
        $poland = (int) \Country::getByIso('PL');
        \Configuration::updateValue('PS_COUNTRY_DEFAULT', $poland);
        \Db::getInstance()->update('country', ['active' => 0], 'id_country != ' . $poland);
        \Db::getInstance()->update('country', ['active' => 1], 'id_country = ' . $poland);
        \Db::getInstance()->update('address_format', ['format' => pSQL(self::ADDRESS_FORMAT)], 'id_country = ' . $poland);
    }

    private function placeBrandFiles(): void
    {
        foreach (['PS_LOGO' => 'wisnik-logo.png', 'PS_FAVICON' => 'wisnik.ico'] as $setting => $file) {
            if (!copy($this->brandDirectory . '/' . $file, _PS_IMG_DIR_ . $file)) {
                throw new \RuntimeException("Cannot copy $file to the img directory");
            }
            \Configuration::updateValue($setting, $file);
        }
    }
}
