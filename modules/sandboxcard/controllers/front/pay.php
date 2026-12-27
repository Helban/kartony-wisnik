<?php

declare(strict_types=1);

use KartonyWisnik\SandboxCard\StripeCheckout;
use KartonyWisnik\SandboxCard\StripeError;

/**
 * Sends the customer from the checkout to the payment page of Stripe. The order is placed when they come back.
 *
 * @property SandboxCard $module
 */
class SandboxcardPayModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $cart = $this->context->cart;
        if (!$this->isTokenValid() || !$this->module->active || !$this->isReady($cart)) {
            Tools::redirect($this->context->link->getPageLink('order'));
        }
        /** @var string|null $refusal other modules may put a reason here */
        $refusal = null;
        Hook::exec('actionSandboxPaymentBefore', ['cart' => $cart, 'refusal' => &$refusal]);
        if ($refusal !== null) {
            $this->sendBack($refusal);
        }
        try {
            $address = $this->openPage($cart);
        } catch (StripeError $error) {
            PrestaShopLogger::addLog('Card: ' . $error->getMessage(), 3, null, 'Cart', (int) $cart->id, true);
            $this->sendBack($this->trans('The payment page did not open. Try again in a moment.', [], 'Modules.Sandboxcard.Shop'));
        }
        Tools::redirect($address);
    }

    private function openPage(Cart $cart): string
    {
        $total = (float) $cart->getOrderTotal(true, Cart::BOTH);
        $back = $this->context->link->getModuleLink($this->module->name, 'back');
        $session = SandboxCard::stripe()->open(
            [
                'shop' => (string) Configuration::get('PS_SHOP_NAME'),
                'name' => $this->trans('Your order', [], 'Modules.Sandboxcard.Shop'),
                'pence' => StripeCheckout::inPence($total),
                'currency' => $this->context->currency->iso_code,
                'cart_id' => (int) $cart->id,
            ],
            [
                // Stripe puts the number of the session in place of the braces, which must not be encoded.
                'paid' => $back . (str_contains($back, '?') ? '&' : '?') . 'session={CHECKOUT_SESSION_ID}',
                'left' => $this->context->link->getPageLink('order'),
            ],
            hash_hmac('sha256', implode('|', [$cart->id, $cart->date_add, $total, (string) Tools::getValue('attempt')]), _COOKIE_KEY_),
        );

        return $session['url'] ?? throw new StripeError('The session has no page.');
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
            // Without this PrestaShop would pick a delivery by itself, or place the order with none.
            && $cart->getDeliveryOption(null, true);
    }

    private function sendBack(string $reason): never
    {
        $this->errors[] = $reason;
        $this->redirectWithNotifications($this->context->link->getPageLink('order'));
        exit;
    }
}
