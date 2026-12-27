<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

enum GuardedAction: string
{
    case Order = 'order';
    case Account = 'account';
    case Message = 'message';

    public function mostFromOneConnection(): int
    {
        return match ($this) {
            self::Order => 6,
            self::Account => 20,
            self::Message => 5,
        };
    }

    public function mostFromEverybody(): int
    {
        return match ($this) {
            self::Order => 60,
            self::Account => 200,
            self::Message => 30,
        };
    }
}
