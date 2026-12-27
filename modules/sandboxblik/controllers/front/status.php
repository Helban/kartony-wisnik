<?php

declare(strict_types=1);

use KartonyWisnik\SandboxBlik\Payments;
use KartonyWisnik\SandboxBlik\StripeError;

/** Tells the thank-you page how the payment is doing. Asks for the key of the order, like the page itself. */
class SandboxblikStatusModuleFrontController extends ModuleFrontController
{
    public function displayAjax(): void
    {
        $order = new Order((int) Tools::getValue('order'));
        if (!Validate::isLoadedObject($order) || !hash_equals((string) $order->secure_key, (string) Tools::getValue('key'))) {
            http_response_code(404);
            $this->ajaxRender('{}');

            return;
        }

        $payments = new Payments();
        try {
            $state = $payments->refresh((int) $order->id, SandboxBlik::stripe());
        } catch (StripeError $error) {
            PrestaShopLogger::addLog('BLIK: ' . $error->getMessage(), 2, null, 'Order', (int) $order->id, true);
            $state = $payments->stateOf((int) $order->id);
        }
        header('Content-Type: application/json');
        $this->ajaxRender((string) json_encode(['state' => $state?->value]));
    }

    public function init(): void
    {
        $this->ajax = true;
        parent::init();
    }
}
