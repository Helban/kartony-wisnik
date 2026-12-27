<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** @phpstan-import-type CategoryRow from Catalogue */
final class CategorySeeder
{
    public function __construct(private readonly \Language $language)
    {
    }

    /**
     * @param list<CategoryRow> $rows
     *
     * @return array<string, int> category ids by key
     */
    public function seed(array $rows): array
    {
        $home = (int) \Configuration::get('PS_HOME_CATEGORY');
        $languageId = (int) $this->language->id;
        $ids = [];
        foreach ($rows as $row) {
            $found = \Category::searchByNameAndParentCategoryId($languageId, $row['name'], $home);
            $category = new \Category($found ? (int) $found['id_category'] : null);
            $category->id_parent = $home;
            $category->active = true;
            $category->name = [$languageId => $row['name']];
            $category->link_rewrite = [$languageId => \Tools::str2url($row['name'])];
            $category->description = [$languageId => $row['description']];
            $category->meta_description = [$languageId => strip_tags($row['description'])];
            $category->groupBox = array_map(intval(...), array_column(\Group::getGroups($languageId), 'id_group'));
            $category->save();
            $ids[$row['key']] = (int) $category->id;
        }

        return $ids;
    }
}
