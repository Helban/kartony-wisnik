<?php

declare(strict_types=1);

use KartonyWisnik\SandboxCard\StripeCheckout;
use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class SandboxCard extends PaymentModule
{
    public const KEY_SETTING = 'SANDBOXCARD_STRIPE_KEY';
    private const HOOKS = ['actionFrontControllerSetMedia', 'displayPaymentReturn', 'paymentOptions'];

    public function __construct()
    {
        $this->name = 'sandboxcard';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->controllers = ['pay', 'back'];
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Card (test mode)', [], 'Modules.Sandboxcard.Admin');
        $this->description = $this->trans('Card payments on the page of a Stripe sandbox. It refuses a live key, so it never takes money.', [], 'Modules.Sandboxcard.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install() && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return Configuration::deleteByName(self::KEY_SETTING) && parent::uninstall();
    }

    public function getContent(): string
    {
        $answer = '';
        if (Tools::isSubmit('submitSandboxcard')) {
            $key = trim((string) Tools::getValue('stripe_key'));
            $isTest = StripeCheckout::isTestKey($key);
            if ($isTest) {
                Configuration::updateValue(self::KEY_SETTING, $key);
            }
            $answer = $isTest
                ? $this->displayConfirmation($this->trans('The key is saved.', [], 'Modules.Sandboxcard.Admin'))
                : $this->displayError($this->trans('This is not a Stripe test key. It starts with "sk_test_" or "rk_test_".', [], 'Modules.Sandboxcard.Admin'));
        }
        $this->context->smarty->assign('has_key', StripeCheckout::isTestKey(self::key()));

        return $answer . $this->display(__FILE__, 'views/templates/admin/settings.tpl');
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if ($this->context->controller instanceof OrderConfirmationController) {
            $this->context->controller->registerStylesheet('sandboxcard', 'modules/sandboxcard/views/css/card.css');
        }
    }

    /**
     * @param array{cart: Cart} $params
     *
     * @return list<PaymentOption>
     */
    public function hookPaymentOptions(array $params): array
    {
        // Amounts go to Stripe in hundredths, and some currencies have none.
        $hasHundredths = (int) (new Currency((int) $params['cart']->id_currency))->precision === 2;
        if (!$hasHundredths || !StripeCheckout::isTestKey(self::key())) {
            return [];
        }
        $this->context->smarty->assign([
            'card_action' => $this->context->link->getModuleLink($this->name, 'pay'),
            'card_attempt' => bin2hex(random_bytes(8)),
        ]);
        $option = (new PaymentOption())
            ->setModuleName($this->name)
            ->setCallToActionText($this->trans('Card', [], 'Modules.Sandboxcard.Shop'))
            ->setForm($this->fetch('module:sandboxcard/views/templates/hook/form.tpl'));

        return [$option];
    }

    /** @param array{order: Order} $params */
    public function hookDisplayPaymentReturn(array $params): string
    {
        return $params['order']->module === $this->name ? $this->fetch('module:sandboxcard/views/templates/hook/return.tpl') : '';
    }

    public static function stripe(): StripeCheckout
    {
        return new StripeCheckout(self::key());
    }

    private static function key(): string
    {
        return (string) Configuration::get(self::KEY_SETTING);
    }
}
