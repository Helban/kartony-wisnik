<?php

declare(strict_types=1);

use KartonyWisnik\DemoGuard\DemoCompany;
use KartonyWisnik\DemoGuard\GuardedAction;
use KartonyWisnik\DemoGuard\Limits;

/**
 * Signs the visitor in as a company that has already been approved.
 *
 * @property DemoGuard $module
 */
class DemoguardCompanyModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $register = $this->context->link->getModuleLink('businessaccounts', 'register');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$this->isTokenValid() || !DemoCompany::isPossible() || $this->context->customer->isLogged()) {
            Tools::redirect($register);
        }
        if (!(new Limits())->allow(GuardedAction::Account)) {
            $this->errors[] = $this->module->refusal();
            $this->redirectWithNotifications($register);
        }

        (new DemoCompany())->open($this->context);
        Tools::redirect($this->context->link->getModuleLink('businessaccounts', 'order', ['example' => 1]));
    }
}
