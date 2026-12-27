<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Enabling a theme takes modules out of hooks without a word. */
final class HooksTest extends TestCase
{
    #[TestWith(['businessaccounts'])]
    #[TestWith(['cartonfinder'])]
    #[TestWith(['demoguard'])]
    #[TestWith(['lockerdelivery'])]
    #[TestWith(['pricenotes'])]
    #[TestWith(['sandboxblik'])]
    public function testAModuleSitsInEveryHookItAsksFor(string $name): void
    {
        $module = \Module::getInstanceByName($name);
        $hooks = (new \ReflectionClassConstant($module, 'HOOKS'))->getValue();

        $missing = array_filter($hooks, static fn (string $hook): bool => !$module->isRegisteredInHook($hook));

        self::assertSame([], array_values($missing));
    }
}
