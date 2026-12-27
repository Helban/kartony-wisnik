<?php

declare(strict_types=1);

use KartonyWisnik\SandboxCard\StripeCheckout;
use KartonyWisnik\SandboxCard\StripeError;
use KartonyWisnik\SandboxCard\Verdict;

/**
 * Where Stripe sends a customer who has paid. The address proves nothing by itself: Stripe is asked about the payment, and
 * the order is placed only for the cart, the customer and the amount it was made for.
 *
 * Known limits: somebody who pays and closes the page before coming back has no order, and a payment for a basket that has
 * changed is not returned. In a sandbox no money is lost by that. With real cards a webhook has to place the order, and a
 * refused one needs a refund.
 *
 * @property SandboxCard $module
 *
 * @phpstan-import-type Session from StripeCheckout
 */
class SandboxcardBackModuleFrontController extends ModuleFrontController
{
    private const LONGEST_WAIT_SECONDS = 30;

    public function postProcess(): void
    {
        $sessionId = (string) Tools::getValue('session');
        // Nobody pays without a customer, and Stripe is not to be asked on behalf of strangers.
        if (!$this->module->active || !$this->context->customer->id || !StripeCheckout::isSessionId($sessionId)) {
            Tools::redirect($this->context->link->getPageLink('order'));
        }
        try {
            $session = SandboxCard::stripe()->read($sessionId);
        } catch (StripeError $error) {
            PrestaShopLogger::addLog('Card: ' . $error->getMessage(), 3, null, null, null, true);
            $this->sendBack($this->trans('We couldn\'t check the payment. Try again in a moment.', [], 'Modules.Sandboxcard.Shop'));
        }
        $cart = new Cart((int) ($session['metadata']['cart_id'] ?? 0));
        if (!Validate::isLoadedObject($cart) || (int) $cart->id_customer !== (int) $this->context->customer->id) {
            Tools::redirect($this->context->link->getPageLink('order'));
        }

        $orderId = $this->orderPlacedMeanwhile($cart);
        if (!$orderId) {
            $refusal = $this->refusalFor($cart, $session);
            if ($refusal !== null) {
                $this->sendBack($refusal);
            }
            $orderId = $this->placeOrder($cart, (string) $session['payment_intent']);
        }
        Tools::redirect($this->context->link->getPageLink('order-confirmation', null, null, [
            'id_cart' => (int) $cart->id,
            'id_module' => (int) $this->module->id,
            'id_order' => $orderId,
            'key' => $this->context->customer->secure_key,
        ]));
    }

    /** A reload or a second tab waits here for the first one. The connection takes the lock with it when it ends. */
    private function orderPlacedMeanwhile(Cart $cart): int
    {
        $db = Db::getInstance();
        $db->getValue(sprintf("SELECT GET_LOCK('sandboxcard_%d', %d)", $cart->id, self::LONGEST_WAIT_SECONDS), false);

        return (int) $db->getValue('SELECT id_order FROM `' . _DB_PREFIX_ . 'orders` WHERE id_cart = ' . (int) $cart->id, false);
    }

    /** @param Session $session */
    private function refusalFor(Cart $cart, array $session): ?string
    {
        $currency = new Currency((int) $cart->id_currency);

        return match (Verdict::on($session, (float) $cart->getOrderTotal(true, Cart::BOTH), (string) $currency->iso_code)) {
            Verdict::Paid => null,
            Verdict::Unpaid => $this->trans('The payment didn\'t go through. You can try again.', [], 'Modules.Sandboxcard.Shop'),
            Verdict::PaidForSomethingElse => $this->trans('The basket changed while you were paying, so we didn\'t take the order. Pay again for what is in it now.', [], 'Modules.Sandboxcard.Shop'),
        };
    }

    private function placeOrder(Cart $cart, string $paymentId): int
    {
        $this->module->validateOrder(
            (int) $cart->id,
            (int) Configuration::get('PS_OS_PAYMENT'),
            (float) $cart->getOrderTotal(true, Cart::BOTH),
            $this->module->displayName,
            null,
            ['transaction_id' => $paymentId],
            (int) $cart->id_currency,
            false,
            $this->context->customer->secure_key,
        );

        return (int) $this->module->currentOrder;
    }

    private function sendBack(string $reason): never
    {
        $this->errors[] = $reason;
        $this->redirectWithNotifications($this->context->link->getPageLink('order'));
        exit;
    }
}
