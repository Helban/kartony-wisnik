<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The files of a shop point at each other by names. A slip would show up only as an empty place on a page. */
final class EditionsTest extends TestCase
{
    private const CONTENT = __DIR__ . '/../../content';

    /** @return iterable<string, array{string}> */
    public static function editions(): iterable
    {
        foreach (glob(self::CONTENT . '/*/shop.json') ?: [] as $file) {
            yield basename(dirname($file)) => [dirname($file)];
        }
    }

    #[DataProvider('editions')]
    public function testProductsPointAtThingsThatExist(string $directory): void
    {
        $facts = self::read("$directory/shop.json");
        $products = self::read("$directory/data/products.json");
        $references = array_column($products, 'sku');
        $families = array_keys(self::read("$directory/data/families.json"));
        $filledInByTheModule = $facts['features']['locker'];

        self::assertSame(array_unique($references), $references);
        self::assertSame([], array_diff(array_column($products, 'family'), $families));
        self::assertSame([], array_diff($families, array_column($products, 'family')), 'families of nothing');
        self::assertSame([], array_values(array_filter($products, static fn (array $product): bool => !is_file(self::CONTENT . '/photos/' . $product['photo']))));
        self::assertContains($facts['extras']['tape']['reference'], $references);
        self::assertContains($facts['extras']['filler']['reference'], $references);
        foreach (self::read("$directory/data/categories.json") as $category) {
            self::assertSame([], array_diff($category['goes_with'], $references), $category['key']);
            foreach (array_filter($products, static fn (array $product): bool => $product['category'] === $category['key']) as $product) {
                self::assertCount(count($category['tiers']), $product['prices'], $product['sku']);
                self::assertSame([], array_diff($category['filters'], array_keys($product['features']), [$filledInByTheModule]), $product['sku']);
            }
        }
    }

    #[DataProvider('editions')]
    public function testMorePiecesNeverCostMoreEach(string $directory): void
    {
        foreach (self::read("$directory/data/products.json") as $product) {
            $falling = $product['prices'];
            rsort($falling);
            self::assertSame($falling, $product['prices'], $product['sku']);
            if (isset($product['promotion'])) {
                self::assertLessThan($product['prices'][0], $product['promotion']['price'], $product['sku']);
                self::assertGreaterThanOrEqual($product['prices'][1], $product['promotion']['price'], $product['sku']);
            }
        }
    }

    #[DataProvider('editions')]
    public function testPagesAndPicturesAreInPlace(string $directory): void
    {
        $facts = self::read("$directory/shop.json");
        $slugs = array_column(self::read("$directory/pages/pages.json"), 'slug');

        self::assertSame([], array_diff([...array_values($facts['pages']), ...$facts['footer']['help']['pages'], ...$facts['footer']['shop']['pages']], $slugs));
        foreach (['logo', 'icon', 'card'] as $picture) {
            self::assertFileExists("$directory/brand/" . $facts[$picture]);
        }
        foreach ($slugs as $slug) {
            $page = (string) file_get_contents("$directory/pages/$slug.html");
            preg_match_all('/\{page:([^}]+)\}/', $page, $links);
            self::assertSame([], array_diff($links[1], $slugs), $slug);
            preg_match_all('/\{img\}\/([\w.-]+)/', $page, $pictures);
            foreach ($pictures[1] as $picture) {
                self::assertFileExists("$directory/pages/$picture");
            }
        }
    }

    /** @return array<mixed> */
    private static function read(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
