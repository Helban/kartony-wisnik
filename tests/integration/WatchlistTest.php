<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use KartonyWisnik\DemoGuard\Watchlist;
use PHPUnit\Framework\TestCase;

/** A controller renamed by an update would quietly leave the watchlist with a name nobody uses. */
final class WatchlistTest extends TestCase
{
    public function testEveryWatchedControllerExists(): void
    {
        $directories = [_PS_ROOT_DIR_ . '/controllers/front', _PS_ROOT_DIR_ . '/modules/ps_onepagecheckout/controllers/front', ...glob(dirname(__DIR__, 2) . '/modules/*/controllers/front') ?: []];
        $sources = '';
        foreach ($directories as $directory) {
            $sources .= implode('', array_map(file_get_contents(...), glob("$directory/*.php") ?: []));
        }
        preg_match_all('/^(?:final )?class (\w+?)(?:Core)?\b/mi', $sources, $classes);

        $unknown = array_diff(array_map(strtolower(...), array_keys(Watchlist::CONTROLLERS)), array_map(strtolower(...), $classes[1]));

        self::assertSame([], $unknown);
    }
}
