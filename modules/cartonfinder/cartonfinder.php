<?php

declare(strict_types=1);

use KartonyWisnik\CartonFinder\CartonCatalogue;
use KartonyWisnik\CartonFinder\CartonFeatures;
use KartonyWisnik\CartonFinder\ExtraProduct;
use KartonyWisnik\CartonFinder\FinderPresenter;
use KartonyWisnik\CartonFinder\FinderWordings;
use KartonyWisnik\CartonFinder\Locker;
use KartonyWisnik\CartonFinder\OwnTranslations;
use KartonyWisnik\CartonFinder\PriceLadder;
use KartonyWisnik\CartonFinder\SettingsForm;
use KartonyWisnik\CartonFinder\TablePresenter;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class CartonFinder extends Module
{
    private const JSON_IN_HTML = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
    /** An item for the first look, before the visitor types their own. */
    private const FIRST_ITEM = [27, 17, 12];
    private const HOOKS = [
        'actionFrontControllerSetMedia',
        'actionProductSave',
        'displayContentWrapperBottom',
        'displayHome',
        'displayProductAdditionalInfo',
    ];

    public function __construct()
    {
        $this->name = 'cartonfinder';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Carton finder', [], 'Modules.Cartonfinder.Admin');
        $this->description = $this->trans('Finds the tightest carton for an item and tells which parcel locker it needs.', [], 'Modules.Cartonfinder.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        OwnTranslations::load($this->getTranslator());

        return parent::install()
            && $this->registerHook(self::HOOKS)
            && CartonFeatures::install([
                'inside' => $this->trans('Inside size', [], 'Modules.Cartonfinder.Admin'),
                'outside' => $this->trans('Outside size', [], 'Modules.Cartonfinder.Admin'),
                'locker' => $this->trans('Smallest parcel locker', [], 'Modules.Cartonfinder.Admin'),
            ]);
    }

    public function uninstall(): bool
    {
        return CartonFeatures::uninstall()
            && ExtraProduct::removeSettings()
            && Configuration::deleteByName(SettingsForm::HELP_ADDRESS)
            && Configuration::deleteByName(SettingsForm::INCHES)
            && parent::uninstall();
    }

    public function getContent(): string
    {
        $form = new SettingsForm($this, $this->context);
        if (!Tools::isSubmit(SettingsForm::SUBMIT)) {
            return $form->render();
        }
        $errors = $form->save();
        $answer = $errors
            ? $this->displayError($errors)
            : $this->displayConfirmation($this->trans('Settings saved.', [], 'Modules.Cartonfinder.Admin'));

        return $answer . $form->render();
    }

    /** @param array{id_product: int|string} $params */
    public function hookActionProductSave(array $params): void
    {
        $this->refreshLocker((int) $params['id_product']);
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if ($this->isHomePage()) {
            foreach (['finder', 'slip', 'table'] as $part) {
                $this->context->controller->registerStylesheet("cartonfinder-$part", "modules/cartonfinder/views/css/$part.css");
            }
        }
    }

    public function hookDisplayHome(): string
    {
        $cartons = (new CartonCatalogue($this->context))->all();
        if (!$cartons) {
            return '';
        }
        $texts = (new FinderWordings($this->context->getTranslator()))->all((string) (float) Configuration::get(ExtraProduct::Tape->contentSetting()));
        $setup = (new FinderPresenter($this->context, $this->lockerLabel(...)))->present($cartons, $texts, $this->sceneAssets());
        [$length, $width, $height] = self::FIRST_ITEM;
        $this->context->smarty->assign([
            'setup' => $setup,
            'setup_json' => json_encode($setup, self::JSON_IN_HTML),
            'sides' => [
                ['label' => $this->trans('Length', [], 'Modules.Cartonfinder.Shop'), 'value' => $length],
                ['label' => $this->trans('Width', [], 'Modules.Cartonfinder.Shop'), 'value' => $width],
                ['label' => $this->trans('Height', [], 'Modules.Cartonfinder.Shop'), 'value' => $height],
            ],
            'help_url' => (string) Configuration::get(SettingsForm::HELP_ADDRESS),
            'has_inches' => (bool) Configuration::get(SettingsForm::INCHES),
            'picture_url' => $this->pictureUrl(),
            'version' => $this->version,
            'script' => $this->scriptUrl('finder.js'),
            'is_net' => (new PriceLadder($this->context))->isNet(),
        ]);

        return $this->fetch('module:cartonfinder/views/templates/hook/finder.tpl');
    }

    public function hookDisplayContentWrapperBottom(): string
    {
        $cartons = $this->isHomePage() ? (new CartonCatalogue($this->context))->all() : [];
        if (!$cartons) {
            return '';
        }
        $this->context->smarty->assign((new TablePresenter($this->context, $this->lockerLabel(...)))->present($cartons));
        $this->context->smarty->assign([
            'script' => $this->scriptUrl('locker-filter.js'),
            'is_net' => (new PriceLadder($this->context))->isNet(),
        ]);

        return $this->fetch('module:cartonfinder/views/templates/hook/table.tpl');
    }

    /** @param array{product: ArrayAccess<string, mixed>} $params */
    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        $features = new CartonFeatures();
        $productId = (int) $params['product']['id_product'];
        $languageId = (int) $this->context->language->id;
        $inside = $features->inside($productId, $languageId);
        $outside = $features->outside($productId, $languageId);
        if (!$inside || !$outside) {
            return '';
        }
        $locker = Locker::smallestFor($outside);
        $this->context->smarty->assign('carton', [
            'inside' => $inside->label($this->context->language->locale),
            'outside' => $outside->label($this->context->language->locale),
            'locker' => match ($locker) {
                Locker::Small => $this->trans('Small', [], 'Modules.Cartonfinder.Shop'),
                Locker::Medium => $this->trans('Medium', [], 'Modules.Cartonfinder.Shop'),
                Locker::Large => $this->trans('Large', [], 'Modules.Cartonfinder.Shop'),
                null => null,
            },
            'locker_height' => $locker?->heightCm(),
        ]);

        return $this->fetch('module:cartonfinder/views/templates/hook/product.tpl');
    }

    public function refreshLocker(int $productId): void
    {
        $features = new CartonFeatures();
        OwnTranslations::load($this->getTranslator());
        $languageId = (int) Configuration::get('PS_LANG_DEFAULT');
        $outside = $features->outside($productId, $languageId);
        $features->saveLocker($productId, $outside ? $this->lockerLabel(Locker::smallestFor($outside)) : '', $languageId);
    }

    /** The label is saved with the product, from the panel or the command line, where shop translations are not loaded. */
    public function lockerLabel(?Locker $locker): string
    {
        return match ($locker) {
            Locker::Small => $this->trans('Small', [], 'Modules.Cartonfinder.Admin'),
            Locker::Medium => $this->trans('Medium', [], 'Modules.Cartonfinder.Admin'),
            Locker::Large => $this->trans('Large', [], 'Modules.Cartonfinder.Admin'),
            null => $this->trans('courier only', [], 'Modules.Cartonfinder.Admin'),
        };
    }

    /** @return array<string, string> */
    private function sceneAssets(): array
    {
        $pictures = $this->getPathUri() . 'views/img/';

        return [
            'board' => $pictures . 'board.webp?v=' . $this->version,
            'paper' => $pictures . 'paper.webp?v=' . $this->version,
            'logo' => _PS_IMG_ . Configuration::get('PS_LOGO'),
            'item' => $this->trans('Your item', [], 'Modules.Cartonfinder.Shop'),
        ];
    }

    /** Pictures of the carton with the logo of this shop, made with bin/make-poster.js, go before those of the module. */
    private function pictureUrl(): string
    {
        return is_file(_PS_IMG_DIR_ . 'cartonfinder/poster.webp') ? _PS_IMG_ . 'cartonfinder/' : $this->getPathUri() . 'views/img/';
    }

    private function isHomePage(): bool
    {
        return $this->context->controller instanceof IndexController;
    }

    /** The version in the address lets browsers keep the file until the module changes. */
    private function scriptUrl(string $file): string
    {
        return $this->getPathUri() . 'views/js/dist/' . $file . '?v=' . $this->version;
    }
}
