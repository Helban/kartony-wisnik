<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/**
 * Compartments of an InPost parcel locker, as published on
 * https://inpost.pl/pomoc-rodzaje-i-wymiary-paczek-kurierskich (read on 27 December 2026).
 * The XS size is left out: it can be ordered only in the InPost mobile app, never by a shop.
 */
enum Locker: string
{
    case Small = 'A';
    case Medium = 'B';
    case Large = 'C';

    private const WIDTH_CM = 38;
    private const DEPTH_CM = 64;

    public static function smallestFor(Dimensions $parcelOutside): ?self
    {
        foreach (self::cases() as $locker) {
            if ($parcelOutside->fitsInto($locker->inside())) {
                return $locker;
            }
        }

        return null;
    }

    public function heightCm(): int
    {
        return match ($this) {
            self::Small => 8,
            self::Medium => 19,
            self::Large => 41,
        };
    }

    public function inside(): Dimensions
    {
        return new Dimensions(self::DEPTH_CM, self::WIDTH_CM, $this->heightCm());
    }
}
