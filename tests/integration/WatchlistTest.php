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
        $sources = '';
        foreach (['controllers/front/*.php', 'modules/ps_onepagecheckout/controllers/front/*.php', 'modules/businessaccounts/controllers/front/*.php'] as $files) {
            $sources .= implode('', array_map(file_get_contents(...), glob(_PS_ROOT_DIR_ . "/$files") ?: []));
        }

        foreach (array_keys(Watchlist::CONTROLLERS) as $controller) {
            self::assertMatchesRegularExpression("/\\bclass $controller(Core)?\\b/i", $sources);
        }
    }
}
