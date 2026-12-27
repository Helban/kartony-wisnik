<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/**
 * One filter template per category, the way the panel of ps_facetedsearch saves them.
 *
 * @phpstan-import-type CategoryRow from Catalogue
 */
final class FilterSeeder
{
    private const CHECKBOXES = 0;

    public function __construct(private readonly FeatureBook $features)
    {
    }

    /**
     * @param list<CategoryRow> $rows
     * @param array<string, int> $categories
     */
    public function seed(array $rows, array $categories): void
    {
        $module = \Module::getInstanceByName('ps_facetedsearch');
        if (!$module instanceof \Ps_Facetedsearch) {
            throw new \RuntimeException('ps_facetedsearch is not installed');
        }
        $db = \Db::getInstance();
        $db->delete('layered_filter');
        $db->delete('layered_filter_shop');
        foreach ($rows as $row) {
            $this->addTemplate($row['name'], $categories[$row['key']], $row['filters']);
        }
        $module->indexFeatures();
        $module->buildLayeredCategories();
    }

    /** @param list<string> $featureNames */
    private function addTemplate(string $name, int $categoryId, array $featureNames): void
    {
        $shopId = (int) \Configuration::get('PS_SHOP_DEFAULT');
        $shown = ['filter_type' => self::CHECKBOXES, 'filter_show_limit' => 0];
        $template = ['shop_list' => [$shopId => $shopId], 'controllers' => ['category'], 'categories' => [$categoryId]];
        foreach ($featureNames as $featureName) {
            $template['layered_selection_feat_' . $this->features->featureId($featureName)] = $shown;
        }
        $db = \Db::getInstance();
        $db->insert('layered_filter', [
            'name' => pSQL($name),
            'filters' => pSQL(serialize($template)),
            'n_categories' => 1,
            'date_add' => date('Y-m-d H:i:s'),
        ]);
        $db->insert('layered_filter_shop', ['id_layered_filter' => (int) $db->Insert_ID(), 'id_shop' => $shopId]);
    }
}
