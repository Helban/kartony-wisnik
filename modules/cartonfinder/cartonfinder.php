<?php

declare(strict_types=1);

use KartonyWisnik\CartonFinder\CartonCatalogue;
use KartonyWisnik\CartonFinder\CartonFeatures;
use KartonyWisnik\CartonFinder\Locker;
use KartonyWisnik\CartonFinder\TablePresenter;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class CartonFinder extends Module
{
    private const HOOKS = [
        'actionFrontControllerSetMedia',
        'actionProductSave',
        'displayContentWrapperBottom',
        'displayProductAdditionalInfo',
    ];

    public function __construct()
    {
        $this->name = 'cartonfinder';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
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
        return parent::install()
            && $this->registerHook(self::HOOKS)
            && CartonFeatures::install([
                'inside' => $this->trans('Size inside', [], 'Modules.Cartonfinder.Admin'),
                'outside' => $this->trans('Size outside', [], 'Modules.Cartonfinder.Admin'),
                'locker' => $this->trans('Smallest parcel locker', [], 'Modules.Cartonfinder.Admin'),
            ]);
    }

    public function uninstall(): bool
    {
        return CartonFeatures::uninstall() && parent::uninstall();
    }

    /** @param array{id_product: int|string} $params */
    public function hookActionProductSave(array $params): void
    {
        $this->refreshLocker((int) $params['id_product']);
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if ($this->isHomePage()) {
            $this->context->controller->registerStylesheet('cartonfinder-table', 'modules/cartonfinder/views/css/table.css');
        }
    }

    public function hookDisplayContentWrapperBottom(): string
    {
        $cartons = $this->isHomePage() ? (new CartonCatalogue($this->context))->all() : [];
        if (!$cartons) {
            return '';
        }
        $this->context->smarty->assign((new TablePresenter($this->context, $this->lockerLabel(...)))->present($cartons));
        $this->context->smarty->assign('script', $this->scriptUrl('locker-filter.js'));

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
        $this->context->smarty->assign('carton', [
            'inside' => $inside->label(),
            'outside' => $outside->label(),
            'locker' => Locker::smallestFor($outside)?->value,
            'locker_height' => Locker::smallestFor($outside)?->heightCm(),
        ]);

        return $this->fetch('module:cartonfinder/views/templates/hook/product.tpl');
    }

    public function refreshLocker(int $productId): void
    {
        $features = new CartonFeatures();
        $languageId = (int) Configuration::get('PS_LANG_DEFAULT');
        $outside = $features->outside($productId, $languageId);
        $features->saveLocker($productId, $outside ? $this->lockerLabel(Locker::smallestFor($outside)) : '', $languageId);
    }

    /** The label is saved with the product, from the panel or the command line, where shop translations are not loaded. */
    public function lockerLabel(?Locker $locker): string
    {
        return match ($locker) {
            Locker::Small => $this->trans('A, small', [], 'Modules.Cartonfinder.Admin'),
            Locker::Medium => $this->trans('B, medium', [], 'Modules.Cartonfinder.Admin'),
            Locker::Large => $this->trans('C, large', [], 'Modules.Cartonfinder.Admin'),
            null => $this->trans('courier only', [], 'Modules.Cartonfinder.Admin'),
        };
    }

    private function isHomePage(): bool
    {
        return $this->context->controller instanceof IndexController;
    }

    /** The version in the address lets browsers keep the file until the module changes. */
    private function scriptUrl(string $file): string
    {
        return $this->getPathUri() . 'views/js/' . $file . '?v=' . $this->version;
    }
}
