<?php

declare(strict_types=1);

use KartonyWisnik\BusinessAccounts\Applications;
use KartonyWisnik\BusinessAccounts\ApplicationStatus;
use KartonyWisnik\BusinessAccounts\CompanyGroup;
use KartonyWisnik\BusinessAccounts\OwnTranslations;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class BusinessAccounts extends Module
{
    private const HOOKS = [
        'actionFrontControllerSetMedia',
        'actionObjectCustomerDeleteAfter',
        'displayContentWrapperBottom',
        'displayCustomerAccount',
    ];

    public function __construct()
    {
        $this->name = 'businessaccounts';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];
        $this->controllers = ['register', 'order'];
        $tabNames = [];
        foreach (Language::getLanguages(false) as $language) {
            $tabNames[$language['locale']] = $this->trans('Business accounts', [], 'Modules.Businessaccounts.Admin', $language['locale']);
        }
        $this->tabs = [[
            'class_name' => 'AdminBusinessAccounts',
            'parent_class_name' => 'AdminParentCustomer',
            'name' => $tabNames,
            'wording' => 'Business accounts',
            'wording_domain' => 'Modules.Businessaccounts.Admin',
            'visible' => true,
        ]];

        parent::__construct();

        $this->displayName = $this->trans('Business accounts', [], 'Modules.Businessaccounts.Admin');
        $this->description = $this->trans('Company accounts with a tax number, approval in the panel, net prices and orders from a pasted list.', [], 'Modules.Businessaccounts.Admin');
        $this->confirmUninstall = $this->trans('Applications will be deleted. The customer group and its prices stay.', [], 'Modules.Businessaccounts.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        OwnTranslations::load($this->getTranslator());
        $names = [];
        foreach (Language::getLanguages(false) as $language) {
            $names[(int) $language['id_lang']] = $this->trans('Companies', [], 'Modules.Businessaccounts.Admin', $language['locale']);
        }

        return parent::install()
            && Applications::createTable()
            && CompanyGroup::create($names)
            && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return Applications::dropTable() && parent::uninstall();
    }

    public function getContent(): void
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminBusinessAccounts'));
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;
        if ($controller instanceof IndexController || ($controller instanceof ModuleFrontController && $controller->module->name === $this->name)) {
            $controller->registerStylesheet('businessaccounts', 'modules/businessaccounts/views/css/business.css');
        }
        if ($controller instanceof OrderController && Group::getPriceDisplayMethod(Group::getCurrent()->id) === PS_TAX_EXC) {
            $controller->registerJavascript(
                'businessaccounts-pay-amount',
                'modules/businessaccounts/views/js/pay-amount.js',
                ['position' => 'bottom', 'priority' => 250],
            );
        }
    }

    /** @param array{object: Customer} $params */
    public function hookActionObjectCustomerDeleteAfter(array $params): void
    {
        (new Applications())->forget((int) $params['object']->id);
    }

    public function hookDisplayContentWrapperBottom(): string
    {
        if (!$this->context->controller instanceof IndexController) {
            return '';
        }
        $this->assignLinks();
        $this->context->smarty->assign('photo_url', $this->getPathUri() . 'views/img/warehouse.webp?v=' . $this->version);

        return $this->fetch('module:businessaccounts/views/templates/hook/promo.tpl');
    }

    public function hookDisplayCustomerAccount(): string
    {
        $theme = $this->context->shop->theme;
        $this->assignLinks();
        $this->context->smarty->assign('is_hummingbird', in_array('hummingbird', [$theme->getName(), $theme->get('parent')], true));

        return $this->fetch('module:businessaccounts/views/templates/hook/account.tpl');
    }

    public function assignLinks(): void
    {
        $link = $this->context->link;
        $this->context->smarty->assign('business', [
            'status' => $this->customerStatus()?->value,
            'register_url' => $link->getModuleLink($this->name, 'register'),
            'order_url' => $link->getModuleLink($this->name, 'order'),
        ]);
    }

    public function customerStatus(): ?ApplicationStatus
    {
        return $this->context->customer->isLogged() ? (new Applications())->statusOf((int) $this->context->customer->id) : null;
    }
}
