<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

final class Carton
{
    /** @param list<array{from: int, price: float}> $ladder */
    public function __construct(
        public readonly int $productId,
        public readonly string $name,
        public readonly string $url,
        public readonly Dimensions $inside,
        public readonly Dimensions $outside,
        public readonly array $ladder,
        public readonly ?string $photo,
    ) {
    }

    public function locker(): ?Locker
    {
        return Locker::smallestFor($this->outside);
    }
}
