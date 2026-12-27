<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/**
 * One shop out of the several this repository can fill: a directory with its goods, pages and brand, and shop.json with
 * its country, money and names.
 *
 * @phpstan-type Facts array{
 *     language: string, locale?: string, date_format?: string, country: string, currency: string, vat_percent: int, modules: list<string>,
 *     settings: array<string, string|int>, in_stock: string, logo: string, icon: string, card: string,
 *     home: array{title: string, description: string},
 *     features: array{inside: string, outside: string, locker: string, range: string},
 *     extras: array{tape: array{reference: string, holds: float}, filler: array{reference: string, holds: float}},
 *     menu_link: string,
 *     footer: array{departments: string, help: array{title: string, pages: list<string>}, shop: array{title: string, pages: list<string>, company: string}},
 *     module_pages: array<string, array{address: string, title: string, description: string}>,
 *     pages: array{measuring: string, terms: string, privacy: string},
 *     consent: string
 * }
 */
final class Edition
{
    /** @var Facts */
    public readonly array $facts;

    public function __construct(public readonly string $directory)
    {
        $file = $directory . '/shop.json';
        if (!is_file($file)) {
            throw new \InvalidArgumentException("There is no shop in $directory");
        }
        $this->facts = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    public function path(string $name): string
    {
        return $this->directory . '/' . $name;
    }
}
