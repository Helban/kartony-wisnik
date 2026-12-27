<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use KartonyWisnik\DemoGuard\GuardedAction;
use KartonyWisnik\DemoGuard\Limits;
use PHPUnit\Framework\TestCase;

final class LimitsTest extends TestCase
{
    protected function setUp(): void
    {
        \Db::getInstance()->delete(Limits::TABLE);
    }

    protected function tearDown(): void
    {
        \Db::getInstance()->delete(Limits::TABLE);
        unset($_SERVER['REMOTE_ADDR']);
    }

    public function testTheSeventhOrderFromOneConnectionIsRefused(): void
    {
        self::assertSame([true, true, true, true, true, true, false], $this->order('192.0.2.1', 7));
        self::assertSame([true], $this->order('192.0.2.2', 1), 'another connection has its own limit');
    }

    public function testManyConnectionsTogetherHaveALimitToo(): void
    {
        $allowed = 0;
        foreach (range(1, 70) as $number) {
            $allowed += (int) $this->order("198.51.100.$number", 1)[0];
        }

        self::assertSame(GuardedAction::Order->mostFromEverybody(), $allowed);
    }

    /** @return list<bool> */
    private function order(string $address, int $times): array
    {
        $_SERVER['REMOTE_ADDR'] = $address;

        return array_map(static fn (): bool => (new Limits())->allow(GuardedAction::Order), range(1, $times));
    }
}
