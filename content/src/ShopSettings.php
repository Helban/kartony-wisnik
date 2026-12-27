<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** Country, money, language and the settings the shop depends on. */
final class ShopSettings
{
    private const CONFIGURATION = [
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
    private const OWN_AUTHOR = 'helban.dev';
    private const ADDRESS_FORMATS = [
        'PL' => "firstname lastname\ncompany\nvat_number\naddress1\npostcode city\nCountry:name\nphone",
        'GB' => "firstname lastname\ncompany\nvat_number\naddress1\ncity\npostcode\nCountry:name\nphone",
    ];

    public function __construct(private readonly Edition $edition)
    {
    }

    public function apply(): \Language
    {
        $language = new \Language((int) \Language::getIdByIso($this->edition->facts['language']));
        if (!\Validate::isLoadedObject($language)) {
            throw new \RuntimeException('Install the shop in the language "' . $this->edition->facts['language'] . '" first');
        }
        $this->nameLanguage($language);
        \Configuration::updateValue('PS_LANG_DEFAULT', (int) $language->id);
        $this->removeOtherModules();
        $this->keepOnlyLanguage((int) $language->id);
        $this->sellAtHome($this->edition->facts['country'], $this->edition->facts['currency']);
        foreach ([...self::CONFIGURATION, ...$this->edition->facts['settings']] as $name => $setting) {
            \Configuration::updateValue($name, $setting);
        }
        \Configuration::updateValue('PS_LABEL_IN_STOCK_PRODUCTS', [$language->id => $this->edition->facts['in_stock']]);
        $this->nameShop();
        $this->placeBrandFiles();
        $this->describeHomePage((int) $language->id);

        return $language;
    }

    /** Search engines read the name from the shop itself, not from the setting. */
    private function nameShop(): void
    {
        $shop = new \Shop((int) \Configuration::get('PS_SHOP_DEFAULT'));
        $shop->name = $this->edition->facts['settings']['PS_SHOP_NAME'];
        $shop->update();
    }

    /** PrestaShop installs English as American, with the month before the day. */
    private function nameLanguage(\Language $language): void
    {
        $facts = $this->edition->facts;
        if (!isset($facts['locale'], $facts['date_format'])) {
            return;
        }
        $language->locale = $facts['locale'];
        $language->language_code = strtolower($facts['locale']);
        $language->date_format_lite = $facts['date_format'];
        $language->date_format_full = $facts['date_format'] . ' H:i:s';
        $language->update();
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
        $home->title = [$languageId => $this->edition->facts['home']['title']];
        $home->description = [$languageId => $this->edition->facts['home']['description']];
        $home->save();
    }

    private function sellAtHome(string $countryIso, string $currencyIso): void
    {
        if (!\Currency::getIdByIsoCode($currencyIso)) {
            $pack = (string) file_get_contents(_PS_ROOT_DIR_ . '/localization/' . strtolower($countryIso) . '.xml');
            (new \LocalizationPack())->loadLocalisationPack($pack, [], false, $countryIso);
        }
        $currencyId = (int) \Currency::getIdByIsoCode($currencyIso);
        if (!$currencyId) {
            throw new \RuntimeException("The localisation pack of $countryIso did not bring $currencyIso");
        }
        \Configuration::updateValue('PS_CURRENCY_DEFAULT', $currencyId);
        foreach (\Currency::getCurrencies(false, false) as $currency) {
            if ((int) $currency['id_currency'] !== $currencyId) {
                (new \Currency((int) $currency['id_currency']))->delete();
            }
        }
        $addressFormat = self::ADDRESS_FORMATS[$countryIso] ?? throw new \RuntimeException("Say how an address is written in $countryIso");
        $countryId = (int) \Country::getByIso($countryIso);
        \Configuration::updateValue('PS_COUNTRY_DEFAULT', $countryId);
        \Db::getInstance()->update('country', ['active' => 0], 'id_country != ' . $countryId);
        \Db::getInstance()->update('country', ['active' => 1], 'id_country = ' . $countryId);
        \Db::getInstance()->update('address_format', ['format' => pSQL($addressFormat)], 'id_country = ' . $countryId);
    }

    private function placeBrandFiles(): void
    {
        ['logo' => $logo, 'icon' => $icon, 'card' => $card] = $this->edition->facts;
        foreach (['PS_LOGO' => $logo, 'PS_FAVICON' => $icon, 'WISNIK_CARD' => $card] as $setting => $file) {
            if (!copy($this->edition->path("brand/$file"), _PS_IMG_DIR_ . $file)) {
                throw new \RuntimeException("Cannot copy $file to the img directory");
            }
            \Configuration::updateValue($setting, $file);
        }
        $posters = glob($this->edition->path('brand/poster*.webp')) ?: [];
        if ($posters && !is_dir(_PS_IMG_DIR_ . 'cartonfinder')) {
            mkdir(_PS_IMG_DIR_ . 'cartonfinder', 0755);
        }
        foreach ($posters as $poster) {
            copy($poster, _PS_IMG_DIR_ . 'cartonfinder/' . basename($poster));
        }
    }
}
