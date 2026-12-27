<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** @phpstan-import-type ProductRow from Catalogue */
final class ProductSeeder
{
    private const STOCK = 5000;
    private const VAT_PERCENT = 23;

    private readonly int $languageId;
    private readonly int $taxRulesId;

    /** @param array<string, int> $categories category ids by key */
    public function __construct(
        \Language $language,
        private readonly FeatureBook $features,
        private readonly array $categories,
        private readonly string $photoDirectory,
    ) {
        $this->languageId = (int) $language->id;
        $this->taxRulesId = $this->findTaxRules();
    }

    /** @param ProductRow $row */
    public function seed(array $row, string $description): \Product
    {
        $categoryId = $this->categories[$row['category']];
        $product = new \Product((int) \Product::getIdByReference($row['sku']) ?: null);
        $product->reference = $row['sku'];
        $product->name = [$this->languageId => $row['name']];
        $product->link_rewrite = [$this->languageId => \Tools::str2url(str_replace('×', 'x', $row['name']))];
        $product->description_short = [$this->languageId => '<p>' . $row['short'] . '</p>'];
        $product->description = [$this->languageId => $description];
        $product->id_category_default = $categoryId;
        $product->id_tax_rules_group = $this->taxRulesId;
        $product->price = PriceSeeder::net($row['prices'][0]);
        $product->weight = $row['weight_kg'];
        // The parcel as it is sent, cartons folded flat: PrestaShop compares it with the size limits of the carriers.
        [$product->width, $product->height, $product->depth] = $row['package_cm'];
        $product->state = \Product::STATE_SAVED;
        $product->active = true;
        $product->save();

        $product->updateCategories([$categoryId]);
        $this->features->describe($product, $row['features']);
        \StockAvailable::setQuantity((int) $product->id, 0, self::STOCK);
        \Tag::deleteTagsForProduct((int) $product->id);
        if ($row['tags']) {
            \Tag::addTags($this->languageId, (int) $product->id, $row['tags']);
        }
        $this->placePhoto($product, $row['photo'], $row['name']);

        return $product;
    }

    /** @param list<string> $references products shown on the page of this one */
    public function recommend(\Product $product, array $references): void
    {
        $product->deleteAccessories();
        $ids = array_map(static fn (string $reference): int => (int) \Product::getIdByReference($reference), $references);
        $product->changeAccessories(array_values(array_diff($ids, [(int) $product->id])));
    }

    private function findTaxRules(): int
    {
        $address = new \Address();
        $address->id_country = (int) \Configuration::get('PS_COUNTRY_DEFAULT');
        foreach (\TaxRulesGroup::getTaxRulesGroups() as $group) {
            $rate = \TaxManagerFactory::getManager($address, (int) $group['id_tax_rules_group'])->getTaxCalculator()->getTotalRate();
            if ((int) $rate === self::VAT_PERCENT) {
                return (int) $group['id_tax_rules_group'];
            }
        }

        throw new \RuntimeException('No tax rule with ' . self::VAT_PERCENT . '% for the default country');
    }

    private function placePhoto(\Product $product, string $file, string $caption): void
    {
        $source = $this->photoDirectory . '/' . $file;
        if (!is_file($source)) {
            fwrite(STDERR, "No photo $file yet\n");

            return;
        }
        $cover = \Product::getCover((int) $product->id);
        if ($cover && $this->isCurrent(new \Image((int) $cover['id_image']), $source)) {
            return;
        }
        $photo = new \Image($cover ? (int) $cover['id_image'] : null);
        $photo->id_product = (int) $product->id;
        $photo->cover = true;
        $photo->legend = [$this->languageId => $caption];
        $photo->save();
        if (!$photo->createImgFolder() || !copy($source, $photo->getPathForCreation() . '.jpg')) {
            throw new \RuntimeException("Cannot store the photo $file");
        }
        $this->makeThumbnails($photo->getPathForCreation());
    }

    private function isCurrent(\Image $photo, string $source): bool
    {
        $stored = $photo->getPathForCreation() . '.jpg';

        return is_file($stored) && hash_file('xxh3', $stored) === hash_file('xxh3', $source);
    }

    private function makeThumbnails(string $path): void
    {
        foreach (\ImageType::getImagesTypes('products') as $type) {
            foreach (['jpg', 'webp'] as $format) {
                $thumbnail = $path . '-' . stripslashes($type['name']) . '.' . $format;
                if (!\ImageManager::resize($path . '.jpg', $thumbnail, (int) $type['width'], (int) $type['height'], $format, true)) {
                    throw new \RuntimeException("Cannot make $thumbnail");
                }
            }
        }
    }
}
