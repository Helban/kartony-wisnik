<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

enum OrderProblem: string
{
    case Unknown = 'unknown';
    case TooFew = 'too_few';
}
