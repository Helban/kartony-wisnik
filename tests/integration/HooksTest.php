<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Enabling a theme takes modules out of hooks without a word. */
final class HooksTest extends TestCase
{
    /** @return iterable<string, array{string}> the modules of the shop these tests run in */
    public static function modules(): iterable
    {
        $edition = \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT')) === 'GB' ? 'en' : 'pl';
        $facts = json_decode((string) file_get_contents(__DIR__ . "/../../content/$edition/shop.json"), true, flags: JSON_THROW_ON_ERROR);
        foreach ($facts['modules'] as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('modules')]
    public function testAModuleSitsInEveryHookItAsksFor(string $name): void
    {
        self::assertTrue(\Module::isInstalled($name));
        $module = \Module::getInstanceByName($name);
        $hooks = (new \ReflectionClassConstant($module, 'HOOKS'))->getValue();

        $missing = array_filter($hooks, static fn (string $hook): bool => !$module->isRegisteredInHook($hook));

        self::assertSame([], array_values($missing));
    }
}
