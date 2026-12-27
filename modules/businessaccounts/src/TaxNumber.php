<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** A tax number that looks right for the country of the shop. */
interface TaxNumber
{
    /** The number the way it is stored: without the country, dashes and spaces. */
    public function digits(): string;

    /** The number the way people of its country write it. */
    public function formatted(): string;
}
