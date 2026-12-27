<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/**
 * Tells which requests leave something in the database. PrestaShop takes most of its forms by GET as well as by POST, so
 * the method of a request says nothing.
 */
final class Watchlist
{
    /** By controller: what a request counts as, and the fields of which at least one makes it count. No fields: always. */
    public const CONTROLLERS = [
        'RegistrationController' => [GuardedAction::Account, ['submitCreate']],
        'IdentityController' => [GuardedAction::Change, ['submitCreate']],
        'AuthController' => [GuardedAction::Account, ['submitLogin', 'submitCreate']],
        'PasswordController' => [GuardedAction::Message, ['email', 'passwd']],
        'ContactController' => [GuardedAction::Message, ['submitMessage']],
        'OrderDetailController' => [GuardedAction::Message, ['submitMessage', 'msgText']],
        'AddressController' => [GuardedAction::Change, ['submitAddress', 'delete']],
        'CartController' => [GuardedAction::Change, ['add', 'update', 'delete', 'addDiscount', 'deleteDiscount']],
        'OrderController' => [GuardedAction::Change, ['submitReorder']],
        'BusinessaccountsRegisterModuleFrontController' => [GuardedAction::Account, ['submitApplication']],
        'SandboxcardBackModuleFrontController' => [GuardedAction::Change, ['session']],
        'BusinessaccountsOrderModuleFrontController' => [GuardedAction::Change, ['submitCheck', 'submitAdd']],
        'Ps_OnepagecheckoutGuestInitModuleFrontController' => [GuardedAction::Account, []],
        'Ps_OnepagecheckoutOpcSubmitModuleFrontController' => [GuardedAction::Account, []],
    ];
    public const CHECKOUT_STEPS = 'Ps_Onepagecheckout';
    /** The checkout asks these again and again for customers it knows, and they create nobody then. */
    private const ONLY_FOR_STRANGERS = ['Ps_OnepagecheckoutGuestInitModuleFrontController', 'Ps_OnepagecheckoutOpcSubmitModuleFrontController'];

    /** @param array<string, mixed> $fields everything the request brings */
    public static function actionOf(string $controller, array $fields, bool $isKnownCustomer): ?GuardedAction
    {
        if ($isKnownCustomer && in_array($controller, self::ONLY_FOR_STRANGERS, true)) {
            return GuardedAction::Change;
        }
        [$action, $triggers] = self::CONTROLLERS[$controller] ?? [str_starts_with($controller, self::CHECKOUT_STEPS) ? GuardedAction::Change : null, []];

        return !$triggers || array_intersect($triggers, array_keys($fields)) ? $action : null;
    }
}
