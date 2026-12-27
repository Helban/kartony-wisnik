<?php

declare(strict_types=1);

use KartonyWisnik\BusinessAccounts\Registration;
use KartonyWisnik\BusinessAccounts\TaxSystem;

/** @property BusinessAccounts $module */
class BusinessaccountsRegisterModuleFrontController extends ModuleFrontController
{
    /** @var array<string, string> */
    private array $formErrors = [];
    private Registration $registration;

    public function postProcess(): void
    {
        $this->registration = new Registration($this->context);
        if (!Tools::isSubmit('submitApplication')) {
            return;
        }
        if (!$this->isTokenValid()) {
            $this->errors[] = $this->trans('This form was open for too long. Please send it again.', [], 'Modules.Businessaccounts.Shop');

            return;
        }
        $this->formErrors = $this->registration->submit();
        if (!$this->formErrors) {
            // A reload must not send the form again.
            $this->redirectWithNotifications($this->context->link->getModuleLink('businessaccounts', 'register'));
        }
    }

    public function initContent(): void
    {
        parent::initContent();
        $this->module->assignLinks();
        $this->context->smarty->assign([
            'entered' => $this->registration->entered,
            'form_errors' => $this->formErrors,
            'tax_country' => TaxSystem::ofShop()->value,
        ]);
        $this->setTemplate('module:businessaccounts/views/templates/front/register.tpl');
    }

    /** @return array<string, mixed> */
    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = $this->trans('Trade account', [], 'Modules.Businessaccounts.Shop');

        return $page;
    }

    /** @return array<string, mixed> */
    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => $this->trans('Trade account', [], 'Modules.Businessaccounts.Shop'),
            'url' => $this->context->link->getModuleLink('businessaccounts', 'register'),
        ];

        return $breadcrumb;
    }
}
