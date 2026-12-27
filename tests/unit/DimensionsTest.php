<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\CartonFinder\Dimensions;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DimensionsTest extends TestCase
{
    #[TestWith(['30 × 20 × 15 cm'])]
    #[TestWith(['30x20x15'])]
    #[TestWith(['wymiar 30,0 X 20.0 * 15 cm'])]
    public function testReadsTheWaysAnOwnerWritesIt(string $text): void
    {
        self::assertEquals(new Dimensions(30, 20, 15), Dimensions::fromText($text));
    }

    #[TestWith([''])]
    #[TestWith(['30 × 20 cm'])]
    #[TestWith(['30 × 20 × 0 cm'])]
    #[TestWith(['duży'])]
    public function testTextWithoutThreeSidesIsNotASize(string $text): void
    {
        self::assertNull(Dimensions::fromText($text));
    }
}
