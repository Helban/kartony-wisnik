<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\CartonFinder\Dimensions;
use KartonyWisnik\CartonFinder\Locker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LockerTest extends TestCase
{
    /** @return iterable<string, array{string, ?Locker}> */
    public static function parcels(): iterable
    {
        yield 'exactly the small one' => ['64 x 38 x 8', Locker::Small];
        yield 'half a centimetre too high for the small one' => ['64 x 38 x 8,5', Locker::Medium];
        yield 'the outside of a carton that is 8 cm high inside' => ['16 x 11 x 9', Locker::Medium];
        yield 'standing on its end' => ['7 x 26 x 36', Locker::Small];
        yield 'exactly the large one' => ['41 x 64 x 38', Locker::Large];
        yield 'two sides over 38 cm, one of them within the height' => ['60 x 40 x 36', Locker::Large];
        yield 'too long' => ['65 x 10 x 5', null];
        yield 'two sides over 41 cm' => ['52 x 42 x 32', null];
    }

    #[DataProvider('parcels')]
    public function testFindsTheSmallestCompartment(string $outside, ?Locker $expected): void
    {
        $parcel = Dimensions::fromText($outside);

        self::assertNotNull($parcel);
        self::assertSame($expected, Locker::smallestFor($parcel));
    }
}
