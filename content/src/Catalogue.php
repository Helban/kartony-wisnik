<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/**
 * @phpstan-type CategoryRow array{key: string, name: string, description: string, tiers: list<int>, company_tier: int, filters: list<string>, goes_with: list<string>}
 * @phpstan-type ProductRow array{sku: string, category: string, family: string, name: string, prices: list<float>, weight_kg: float, package_cm: list<int>, features: array<string, string>, tags: list<string>, photo: string, short: string, promotion?: array{price: float, earlier_price: float}}
 */
final class Catalogue
{
    /** @var list<CategoryRow> */
    private readonly array $categories;
    /** @var list<ProductRow> */
    private readonly array $products;
    /** @var array<string, string> */
    private readonly array $families;

    public function __construct(string $directory)
    {
        $this->categories = $this->read($directory . '/categories.json');
        $this->products = $this->read($directory . '/products.json');
        $this->families = $this->read($directory . '/families.json');
    }

    /** @return list<CategoryRow> */
    public function categories(): array
    {
        return $this->categories;
    }

    /** @return list<ProductRow> */
    public function products(): array
    {
        return $this->products;
    }

    /** @return CategoryRow */
    public function category(string $key): array
    {
        foreach ($this->categories as $category) {
            if ($category['key'] === $key) {
                return $category;
            }
        }

        throw new \OutOfBoundsException("No category \"$key\" in categories.json");
    }

    public function familyDescription(string $family): string
    {
        return $this->families[$family] ?? throw new \OutOfBoundsException("No description of \"$family\" in families.json");
    }

    /** @return array<mixed> */
    private function read(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
