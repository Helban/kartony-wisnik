<?php

declare(strict_types=1);

namespace KartonyWisnik\LockerDelivery;

/**
 * Parcel lockers to choose from, by the country of the shop. The lists in data are made up: the map of InPost needs a token
 * of a company account. A shop that has one replaces this class and leaves the rest of the module alone.
 *
 * @phpstan-type Point array{code: string, city: string, street: string, postcode: string, hint: string}
 */
final class Points
{
    private const OTHER_COUNTRIES = 'gb';

    /** @var array<string, Point> */
    private readonly array $byCode;

    public function __construct(string $file)
    {
        $points = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->byCode = array_column($points, null, 'code');
    }

    public static function ofShop(): self
    {
        $file = static fn (string $country): string => dirname(__DIR__) . '/data/points-' . strtolower($country) . '.json';
        $ofCountry = $file((string) \Country::getIsoById((int) \Configuration::get('PS_COUNTRY_DEFAULT')));

        return new self(is_file($ofCountry) ? $ofCountry : $file(self::OTHER_COUNTRIES));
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
