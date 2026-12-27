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
    private const LONGEST_WAIT_SECONDS = 30;

    public function postProcess(): void
    {
        $cart = $this->context->cart;
        if (!$this->isTokenValid() || !$this->module->active || !$this->isReady($cart)) {
            Tools::redirect($this->context->link->getPageLink('order'));
        }
        $placedOrder = $this->orderPlacedMeanwhile($cart);
        if ($placedOrder) {
            $this->thankFor($placedOrder, $cart);
        }
        $code = (string) preg_replace('/\s+/', '', (string) Tools::getValue('blik_code'));
        $refusal = $this->refusalFor($cart, $code);
        if ($refusal !== null) {
            $this->sendBack($refusal);
        }
        $this->placeOrder($cart, $code);
        $this->thankFor((int) $this->module->currentOrder, $cart);
    }

    /** Two clicks or two tabs wait here for each other. The connection takes the lock with it when it ends. */
    private function orderPlacedMeanwhile(Cart $cart): int
    {
        $db = Db::getInstance();
        $db->getValue(sprintf("SELECT GET_LOCK('sandboxblik_%d', %d)", $cart->id, self::LONGEST_WAIT_SECONDS), false);

        return (int) $db->getValue('SELECT id_order FROM `' . _DB_PREFIX_ . 'orders` WHERE id_cart = ' . (int) $cart->id, false);
    }

    private function refusalFor(Cart $cart, string $code): ?string
    {
        if (!preg_match('/^\d{6}$/', $code)) {
            return $this->trans('A BLIK code has six digits. Here any will do, for example 123456.', [], 'Modules.Sandboxblik.Shop');
        }
        /** @var string|null $refusal other modules may put a reason here */
        $refusal = null;
        Hook::exec('actionSandboxPaymentBefore', ['cart' => $cart, 'refusal' => &$refusal]);

        return $refusal;
    }

    private function placeOrder(Cart $cart, string $code): void
    {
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
            [],
            (int) $cart->id_currency,
            false,
            $this->context->customer->secure_key,
        );
        (new Payments())->remember((int) $this->module->currentOrder, $payment['id']);
    }

    private function thankFor(int $orderId, Cart $cart): never
    {
        Tools::redirect($this->context->link->getPageLink('order-confirmation', null, null, [
            'id_cart' => (int) $cart->id,
            'id_module' => (int) $this->module->id,
            'id_order' => $orderId,
            'key' => $this->context->customer->secure_key,
        ]));
        exit;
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

    /**
     * One form sent twice is one payment. Stripe also repeats its errors for the same key, so every form that is shown
     * brings a number of its own and the next try is a new one.
     */
    private function onceKey(Cart $cart, float $total, string $code): string
    {
        return hash_hmac('sha256', implode('|', [$cart->id, $cart->date_add, $total, $code, (string) Tools::getValue('attempt')]), _COOKIE_KEY_);
    }

    private function sendBack(string $reason): never
    {
        $this->errors[] = $reason;
        $this->redirectWithNotifications($this->context->link->getPageLink('order'));
        exit;
    }
}
