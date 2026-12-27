<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** Features and their values by name, created on first use. */
final class FeatureBook
{
    public function __construct(private readonly \Language $language)
    {
    }

    public function featureId(string $name): int
    {
        return (int) \Feature::addFeatureImport($name);
    }

    /** @param array<string, string> $features */
    public function describe(\Product $product, array $features): void
    {
        $product->deleteFeatures();
        foreach ($features as $name => $label) {
            $featureId = $this->featureId($name);
            $labelId = (int) \FeatureValue::addFeatureValueImport($featureId, $label, null, (int) $this->language->id);
            \Product::addFeatureProductImport((int) $product->id, $featureId, $labelId);
        }
    }
}
