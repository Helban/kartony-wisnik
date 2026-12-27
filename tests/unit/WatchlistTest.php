<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\DemoGuard\GuardedAction;
use KartonyWisnik\DemoGuard\Watchlist;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WatchlistTest extends TestCase
{
    /** @return iterable<string, array{string, array<string, string>, bool, ?GuardedAction}> */
    public static function requests(): iterable
    {
        yield 'looking at the registration form' => ['RegistrationController', [], false, null];
        yield 'sending it' => ['RegistrationController', ['submitCreate' => '1'], false, GuardedAction::Account];
        yield 'guessing a password' => ['AuthController', ['submitLogin' => '1'], false, GuardedAction::Account];
        yield 'writing to the shop' => ['ContactController', ['submitMessage' => ''], false, GuardedAction::Message];
        yield 'writing about an order' => ['OrderDetailController', ['submitMessage' => '1'], true, GuardedAction::Message];
        yield 'looking at an order' => ['OrderDetailController', ['id_order' => '7'], true, null];
        yield 'looking at the cart' => ['CartController', ['action' => 'show'], false, null];
        yield 'adding to it' => ['CartController', ['add' => '1'], false, GuardedAction::Change];
        yield 'a stranger leaves an e-mail in the checkout' => ['Ps_OnepagecheckoutGuestInitModuleFrontController', [], false, GuardedAction::Account];
        yield 'a stranger sends the whole checkout' => ['Ps_OnepagecheckoutOpcSubmitModuleFrontController', [], false, GuardedAction::Account];
        yield 'a known customer sends it' => ['Ps_OnepagecheckoutOpcSubmitModuleFrontController', [], true, GuardedAction::Change];
        yield 'another step of the checkout' => ['Ps_OnepagecheckoutSaveAddressModuleFrontController', [], true, GuardedAction::Change];
        yield 'any other page' => ['ProductController', ['id_product' => '1'], false, null];
    }

    /** @param array<string, string> $fields */
    #[DataProvider('requests')]
    public function testWhatARequestCountsAs(string $controller, array $fields, bool $isKnownCustomer, ?GuardedAction $expected): void
    {
        self::assertSame($expected, Watchlist::actionOf($controller, $fields, $isKnownCustomer));
    }
}
