<?php

declare(strict_types=1);

use KartonyWisnik\SandboxBlik\Payments;
use KartonyWisnik\SandboxBlik\StripeClient;
use KartonyWisnik\SandboxBlik\StripeError;

/**
 * Takes the code from the checkout, starts the payment and places the order.
 *
 * @property SandboxBlik $module
 */
class SandboxblikPayModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $cart = $this->context->cart;
        if (!$this->isTokenValid() || !$this->module->active || !$this->isReady($cart)) {
            Tools::redirect($this->context->link->getPageLink('order'));
        }
        $code = (string) preg_replace('/\s+/', '', (string) Tools::getValue('blik_code'));
        if (!preg_match('/^\d{6}$/', $code)) {
            $this->sendBack($this->trans('A BLIK code has six digits. Here any will do, for example 123456.', [], 'Modules.Sandboxblik.Shop'));
        }

        /** @var string|null $refusal other modules may put a reason here */
        $refusal = null;
        Hook::exec('actionSandboxPaymentBefore', ['cart' => $cart, 'refusal' => &$refusal]);
        if ($refusal !== null) {
            $this->sendBack($refusal);
        }

        $total = (float) $cart->getOrderTotal(true, Cart::BOTH);
        try {
            $payment = SandboxBlik::stripe()->start(StripeClient::inGrosze($total), $code, (int) $cart->id, $this->onceKey($cart, $total, $code));
        } catch (StripeError $error) {
            PrestaShopLogger::addLog('BLIK: ' . $error->getMessage(), 3, null, 'Cart', (int) $cart->id, true);
            $this->sendBack($this->trans('The test bank did not answer. Try again in a moment.', [], 'Modules.Sandboxblik.Shop'));
        }

        $this->module->validateOrder(
            (int) $cart->id,
            Payments::waitingOrderState(),
            $total,
            $this->module->displayName,
            null,
            ['transaction_id' => $payment['id']],
            (int) $cart->id_currency,
            false,
            $this->context->customer->secure_key,
        );
        (new Payments())->remember((int) $this->module->currentOrder, $payment['id']);

        Tools::redirect($this->context->link->getPageLink('order-confirmation', null, null, [
            'id_cart' => (int) $cart->id,
            'id_module' => (int) $this->module->id,
            'id_order' => (int) $this->module->currentOrder,
            'key' => $this->context->customer->secure_key,
        ]));
    }

    private function isReady(Cart $cart): bool
    {
        return Validate::isLoadedObject($cart)
            && $cart->id_customer
            && (int) $cart->id_customer === (int) $this->context->customer->id
            && $cart->id_address_delivery
            && $cart->id_address_invoice
            && $cart->nbProducts() > 0
            && $cart->checkQuantities() === true
            && !$cart->orderExists();
    }

    /** The same cart, amount and code sent twice are one payment. A new code starts a new one. */
    private function onceKey(Cart $cart, float $total, string $code): string
    {
        return hash_hmac('sha256', implode('|', [$cart->id, $cart->date_add, $total, $code]), _COOKIE_KEY_);
    }

    private function sendBack(string $reason): never
    {
        $this->errors[] = $reason;
        $this->redirectWithNotifications($this->context->link->getPageLink('order'));
        exit;
    }
}
