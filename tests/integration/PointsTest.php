<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests\Integration;

use KartonyWisnik\LockerDelivery\Points;
use PHPUnit\Framework\TestCase;

/** The order of the town and the postcode comes from the address format of the country in the database. */
final class PointsTest extends TestCase
{
    public function testWritesAnAddressTheWayItsCountryDoes(): void
    {
        $isBritish = \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT')) === 'GB';
        $points = Points::ofShop();
        $point = $points->find($isBritish ? 'DEMO-LEE01' : 'POKAZ-LOD01');

        self::assertNotNull($point);
        self::assertSame($isBritish ? '9 Canal Yard, Leeds LS1 4CV' : 'ul. Fabryczna 120, 90-001 Łódź', $points->addressOf($point));
    }
}
