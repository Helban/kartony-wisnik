<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/** What visitors may do only so many times an hour. */
enum GuardedAction: string
{
    case Order = 'order';
    case Account = 'account';
    case Message = 'message';
    /** Everything else that leaves a row in the database: carts, addresses, steps of the checkout. */
    case Change = 'change';

    public function mostFromOneConnection(): int
    {
        return match ($this) {
            self::Order => 6,
            self::Account => 20,
            self::Message => 5,
            self::Change => 600,
        };
    }

    public function mostFromEverybody(): int
    {
        return match ($this) {
            self::Order => 60,
            self::Account => 200,
            self::Message => 30,
            self::Change => 6000,
        };
    }
}
