<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/**
 * Product features the module works on. The owner fills in the size inside and outside, the module keeps the locker up
 * to date, so that the shop can be filtered by it.
 */
final class CartonFeatures
{
    public const INSIDE = 'CARTONFINDER_FEATURE_INSIDE';
    public const OUTSIDE = 'CARTONFINDER_FEATURE_OUTSIDE';
    public const LOCKER = 'CARTONFINDER_FEATURE_LOCKER';

    /** @param array{inside: string, outside: string, locker: string} $names used only for features that do not exist yet */
    public static function install(array $names): bool
    {
        return \Configuration::updateValue(self::INSIDE, (int) \Feature::addFeatureImport($names['inside']))
            && \Configuration::updateValue(self::OUTSIDE, (int) \Feature::addFeatureImport($names['outside']))
            && \Configuration::updateValue(self::LOCKER, (int) \Feature::addFeatureImport($names['locker']));
    }

    /** The features stay after the module is gone: they describe products and belong to the shop. */
    public static function uninstall(): bool
    {
        return \Configuration::deleteByName(self::INSIDE)
            && \Configuration::deleteByName(self::OUTSIDE)
            && \Configuration::deleteByName(self::LOCKER);
    }

    public function inside(int $productId, int $languageId): ?Dimensions
    {
        return $this->size(self::INSIDE, $productId, $languageId);
    }

    public function outside(int $productId, int $languageId): ?Dimensions
    {
        return $this->size(self::OUTSIDE, $productId, $languageId);
    }

    public function saveLocker(int $productId, string $label, int $languageId): void
    {
        $featureId = (int) \Configuration::get(self::LOCKER);
        \Db::getInstance()->delete('feature_product', 'id_product = ' . $productId . ' AND id_feature = ' . $featureId);
        if ($label !== '') {
            $labelId = (int) \FeatureValue::addFeatureValueImport($featureId, $label, null, $languageId);
            \Product::addFeatureProductImport($productId, $featureId, $labelId);
        }
    }

    private function size(string $setting, int $productId, int $languageId): ?Dimensions
    {
        $query = (new \DbQuery())
            ->select('text.value')
            ->from('feature_product', 'assigned')
            ->innerJoin('feature_value_lang', 'text', 'text.id_feature_value = assigned.id_feature_value AND text.id_lang = ' . $languageId)
            ->where('assigned.id_product = ' . $productId)
            ->where('assigned.id_feature = ' . (int) \Configuration::get($setting));

        return Dimensions::fromText((string) \Db::getInstance()->getValue($query));
    }
}
