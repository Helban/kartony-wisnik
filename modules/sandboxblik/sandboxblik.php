<?php

declare(strict_types=1);

use KartonyWisnik\SandboxBlik\OwnTranslations;
use KartonyWisnik\SandboxBlik\Payments;
use KartonyWisnik\SandboxBlik\PaymentState;
use KartonyWisnik\SandboxBlik\StripeClient;
use KartonyWisnik\SandboxBlik\StripeError;
use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class SandboxBlik extends PaymentModule
{
    public const KEY_SETTING = 'SANDBOXBLIK_STRIPE_KEY';
    /** Shown when the page has stopped asking. */
    private const LATE = 'late';
    private const HOOKS = ['actionDemoShopSweep', 'actionFrontControllerSetMedia', 'displayPaymentReturn', 'paymentOptions'];

    public function __construct()
    {
        $this->name = 'sandboxblik';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->controllers = ['pay', 'status'];
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('BLIK (test mode)', [], 'Modules.Sandboxblik.Admin');
        $this->description = $this->trans('BLIK through a Stripe sandbox. It refuses a live key, so it never takes money.', [], 'Modules.Sandboxblik.Admin');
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
            $names[(int) $language['id_lang']] = $this->trans('Waiting for BLIK', [], 'Modules.Sandboxblik.Admin', $language['locale']);
        }

        return parent::install()
            && Payments::createTable()
            && Payments::createOrderState($this->name, $names)
            && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return Configuration::deleteByName(self::KEY_SETTING) && Payments::dropTable() && parent::uninstall();
    }

    public function getContent(): string
    {
        $answer = '';
        if (Tools::isSubmit('submitSandboxblik')) {
            $key = trim((string) Tools::getValue('stripe_key'));
            $isTest = StripeClient::isTestKey($key);
            if ($isTest) {
                Configuration::updateValue(self::KEY_SETTING, $key);
            }
            $answer = $isTest
                ? $this->displayConfirmation($this->trans('The key is saved.', [], 'Modules.Sandboxblik.Admin'))
                : $this->displayError($this->trans('This is not a Stripe test key. It starts with "sk_test_" or "rk_test_".', [], 'Modules.Sandboxblik.Admin'));
        }
        $this->context->smarty->assign('has_key', StripeClient::isTestKey(self::key()));

        return $answer . $this->display(__FILE__, 'views/templates/admin/settings.tpl');
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;
        if ($controller instanceof OrderController || $controller instanceof OrderConfirmationController) {
            $controller->registerStylesheet('sandboxblik', 'modules/sandboxblik/views/css/blik.css');
        }
    }

    /**
     * @param array{cart: Cart} $params
     *
     * @return list<PaymentOption>
     */
    public function hookPaymentOptions(array $params): array
    {
        $currency = new Currency((int) $params['cart']->id_currency);
        if ($currency->iso_code !== 'PLN' || !StripeClient::isTestKey(self::key())) {
            return [];
        }
        $this->context->smarty->assign([
            'blik_action' => $this->context->link->getModuleLink($this->name, 'pay'),
            'blik_attempt' => bin2hex(random_bytes(8)),
        ]);
        $option = (new PaymentOption())
            ->setModuleName($this->name)
            ->setCallToActionText($this->trans('BLIK', [], 'Modules.Sandboxblik.Shop'))
            ->setForm($this->fetch('module:sandboxblik/views/templates/hook/form.tpl'));

        return [$option];
    }

    /** @param array{order: Order} $params */
    public function hookDisplayPaymentReturn(array $params): string
    {
        $order = $params['order'];
        $state = $order->module === $this->name ? (new Payments())->stateOf((int) $order->id) : null;
        if (!$state) {
            return '';
        }
        $this->context->smarty->assign('blik', [
            'state' => $state->value,
            'status_url' => $this->context->link->getModuleLink($this->name, 'status', ['order' => (int) $order->id, 'key' => $order->secure_key]),
            'script' => $this->getPathUri() . 'views/js/status.js?v=' . $this->version,
            'states' => [
                PaymentState::Waiting->value => $this->trans('Your code is accepted. We are waiting for the bank, it takes about 20 seconds.', [], 'Modules.Sandboxblik.Shop'),
                self::LATE => $this->trans('The bank has not answered yet. We ask it every quarter of an hour, so come back to this page later.', [], 'Modules.Sandboxblik.Shop'),
                PaymentState::Paid->value => $this->trans('Paid. In a real shop we would start packing now.', [], 'Modules.Sandboxblik.Shop'),
                PaymentState::Failed->value => $this->trans('The bank refused the payment. Put the products in the basket again and use another code.', [], 'Modules.Sandboxblik.Shop'),
            ],
        ]);

        return $this->fetch('module:sandboxblik/views/templates/hook/return.tpl');
    }

    /** Customers close the page before the bank answers. Their orders are finished here. */
    public function hookActionDemoShopSweep(): void
    {
        if (!StripeClient::isTestKey(self::key())) {
            return;
        }
        $payments = new Payments();
        foreach ($payments->waiting() as $orderId) {
            try {
                $payments->refresh($orderId, self::stripe());
            } catch (StripeError $error) {
                PrestaShopLogger::addLog('BLIK: ' . $error->getMessage(), 2, null, 'Order', $orderId, true);
            }
        }
    }

    public static function stripe(): StripeClient
    {
        return new StripeClient(self::key());
    }

    private static function key(): string
    {
        return (string) Configuration::get(self::KEY_SETTING);
    }
}
