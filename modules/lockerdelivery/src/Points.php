<?php

declare(strict_types=1);

namespace KartonyWisnik\LockerDelivery;

/**
 * Parcel lockers to choose from. The list in data/points.json is made up: the map of InPost needs a token of a company
 * account. A shop that has one replaces this class and leaves the rest of the module alone.
 *
 * @phpstan-type Point array{code: string, city: string, street: string, postcode: string, hint: string}
 */
final class Points
{
    /** @var array<string, Point> */
    private readonly array $byCode;

    public function __construct(string $file)
    {
        $points = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->byCode = array_column($points, null, 'code');
    }

    /** @return Point|null */
    public function find(string $code): ?array
    {
        return $this->byCode[$code] ?? null;
    }

    /** @return array<string, list<Point>> */
    public function byCity(): array
    {
        $cities = [];
        foreach ($this->byCode as $point) {
            $cities[$point['city']][] = $point;
        }

        return $cities;
    }
}
