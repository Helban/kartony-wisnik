<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** A tax number whose own digits say that it may be right. */
interface TaxNumber
{
    /** The number the way it is stored: without the country, dashes and spaces. */
    public function digits(): string;

    /** The number the way people of its country write it. */
    public function formatted(): string;
}
