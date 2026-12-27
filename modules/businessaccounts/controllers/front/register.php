<?php

declare(strict_types=1);

use KartonyWisnik\BusinessAccounts\Registration;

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
            $this->errors[] = $this->trans('The form was open for too long. Send it once more.', [], 'Modules.Businessaccounts.Shop');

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
        ]);
        $this->setTemplate('module:businessaccounts/views/templates/front/register.tpl');
    }

    /** @return array<string, mixed> */
    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = $this->trans('Company account', [], 'Modules.Businessaccounts.Shop');

        return $page;
    }

    /** @return array<string, mixed> */
    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => $this->trans('Company account', [], 'Modules.Businessaccounts.Shop'),
            'url' => $this->context->link->getModuleLink('businessaccounts', 'register'),
        ];

        return $breadcrumb;
    }
}
