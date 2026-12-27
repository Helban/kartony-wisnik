<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** Length, width and height in centimetres. */
final class Dimensions
{
    public function __construct(
        public readonly float $length,
        public readonly float $width,
        public readonly float $height,
    ) {
        if (min($length, $width, $height) <= 0) {
            throw new \InvalidArgumentException('Every side has to be longer than zero');
        }
    }

    /** Reads what an owner types into a product feature: "30 × 20 × 15 cm", "30x20x15", "30,5 x 20 x 15". */
    public static function fromText(string $text): ?self
    {
        $side = '(\d+(?:[.,]\d+)?)';
        if (!preg_match("/$side\s*[x×*]\s*$side\s*[x×*]\s*$side/ui", $text, $sides)) {
            return null;
        }
        [$length, $width, $height] = array_map(static fn (string $side): float => (float) strtr($side, ',', '.'), array_slice($sides, 1));

        return min($length, $width, $height) > 0 ? new self($length, $width, $height) : null;
    }

    /** @return array{float, float, float} from the shortest side */
    public function sorted(): array
    {
        $sides = $this->sides();
        sort($sides);

        return $sides;
    }

    /** Whether a box of this size goes into the other one, turned any way round. */
    public function fitsInto(self $space): bool
    {
        $room = $space->sorted();
        foreach ($this->sorted() as $rank => $side) {
            if ($side > $room[$rank]) {
                return false;
            }
        }

        return true;
    }

    /** @return array{float, float, float} length, width, height */
    public function sides(): array
    {
        return [$this->length, $this->width, $this->height];
    }

    public function litres(): float
    {
        return $this->length * $this->width * $this->height / 1000;
    }

    public function label(string $locale): string
    {
        $numbers = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $sides = array_map(static fn (float $side): string => (string) $numbers->format($side), $this->sides());

        return implode(' × ', $sides) . ' cm';
    }
}
