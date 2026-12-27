<?php

declare(strict_types=1);

use KartonyWisnik\LockerDelivery\Choice;
use KartonyWisnik\LockerDelivery\LockerCarrier;
use KartonyWisnik\LockerDelivery\OwnTranslations;
use KartonyWisnik\LockerDelivery\Points;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class LockerDelivery extends CarrierModule
{
    private const FIELD = 'locker_point';
    private const HOOKS = [
        'actionFrontControllerSetMedia',
        'actionSandboxPaymentBefore',
        'actionValidateStepComplete',
        'displayAdminOrderSide',
        'displayCarrierExtraContent',
        'displayOrderConfirmation',
        'displayOrderDetail',
    ];

    public function __construct()
    {
        $this->name = 'lockerdelivery';
        $this->tab = 'shipping_logistics';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Parcel locker delivery', [], 'Modules.Lockerdelivery.Admin');
        $this->description = $this->trans('A carrier with a list of parcel lockers in the checkout.', [], 'Modules.Lockerdelivery.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        OwnTranslations::load($this->getTranslator());
        $delay = [];
        foreach (Language::getLanguages(false) as $language) {
            $delay[(int) $language['id_lang']] = $this->trans('A locker you choose below', [], 'Modules.Lockerdelivery.Admin', $language['locale']);
        }

        return parent::install()
            && Choice::createTable()
            && LockerCarrier::create($this->name, $this->trans('Parcel locker', [], 'Modules.Lockerdelivery.Admin'), $delay)
            && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return LockerCarrier::remove() && Choice::dropTable() && parent::uninstall();
    }

    /**
     * The price comes from the ranges set in the panel.
     *
     * @param Cart $params
     * @param float $shipping_cost
     */
    public function getOrderShippingCost($params, $shipping_cost): float
    {
        return (float) $shipping_cost;
    }

    /** @param Cart $params */
    public function getOrderShippingCostExternal($params): bool
    {
        return false;
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if ($this->context->controller instanceof OrderController) {
            $this->context->controller->registerJavascript(
                'lockerdelivery-choice',
                'modules/lockerdelivery/views/js/choice.js',
                ['position' => 'bottom', 'priority' => 250],
            );
        }
    }

    /** @param array{carrier: array<string, mixed>} $params */
    public function hookDisplayCarrierExtraContent(array $params): string
    {
        $this->context->smarty->assign('locker_choice', [
            'field' => self::FIELD,
            // The key PrestaShop gives to a delivery made of one carrier.
            'delivery' => (int) $params['carrier']['id'] . ',',
            'cities' => $this->points()->byCity(),
            'code' => (new Choice())->ofCart((int) $this->context->cart->id),
        ]);

        return $this->fetch('module:lockerdelivery/views/templates/hook/choice.tpl');
    }

    /** @param array{step_name: string, request_params: array<string, mixed>, completed: bool} $params */
    public function hookActionValidateStepComplete(array $params): void
    {
        if ($params['step_name'] !== 'delivery') {
            return;
        }
        $code = $params['request_params'][self::FIELD] ?? '';
        if (is_string($code) && $this->points()->find($code)) {
            (new Choice())->save((int) $this->context->cart->id, $code);

            return;
        }
        $this->context->controller->errors[] = $this->trans('Choose a parcel locker from the list.', [], 'Modules.Lockerdelivery.Shop');
        $params['completed'] = false;
    }

    /**
     * The payment asks once more: a request may reach it without the checkout.
     *
     * @param array{cart: Cart, refusal: ?string} $params
     */
    public function hookActionSandboxPaymentBefore(array $params): void
    {
        $cart = $params['cart'];
        $carriers = array_filter(explode(',', implode(',', $cart->getDeliveryOption(null, true) ?: [])));
        $goesToLocker = array_filter($carriers, static fn (string $id): bool => LockerCarrier::delivers((int) $id));
        if ($goesToLocker && !$this->points()->find((new Choice())->ofCart((int) $cart->id))) {
            $params['refusal'] = $this->trans('Choose a parcel locker from the list.', [], 'Modules.Lockerdelivery.Shop');
        }
    }

    /** @param array{order: Order} $params */
    public function hookDisplayOrderConfirmation(array $params): string
    {
        return $this->showPoint($params['order'], 'shop.tpl');
    }

    /** @param array{order: Order} $params */
    public function hookDisplayOrderDetail(array $params): string
    {
        return $this->showPoint($params['order'], 'shop.tpl');
    }

    /** @param array{id_order: int|string} $params */
    public function hookDisplayAdminOrderSide(array $params): string
    {
        return $this->showPoint(new Order((int) $params['id_order']), 'panel.tpl');
    }

    private function showPoint(Order $order, string $template): string
    {
        $point = LockerCarrier::delivers((int) $order->id_carrier)
            ? $this->points()->find((new Choice())->ofCart((int) $order->id_cart))
            : null;
        if (!$point) {
            return '';
        }
        $this->context->smarty->assign('locker_point', $point + ['address' => $this->points()->addressOf($point)]);

        return $this->fetch('module:lockerdelivery/views/templates/hook/' . $template);
    }

    private function points(): Points
    {
        return Points::ofShop();
    }
}
