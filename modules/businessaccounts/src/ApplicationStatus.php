<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

enum ApplicationStatus: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
