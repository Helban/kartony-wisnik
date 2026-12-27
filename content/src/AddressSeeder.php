<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** Friendly addresses of module pages, the ones the panel keeps under "SEO and URLs". */
final class AddressSeeder
{
    public function __construct(private readonly \Language $language)
    {
    }

    /** @param array<string, array{address: string, title: string, description: string}> $pages by the name PrestaShop gives them */
    public function seed(array $pages): void
    {
        $languageId = (int) $this->language->id;
        foreach ($pages as $name => ['address' => $address, 'title' => $title, 'description' => $description]) {
            $known = \Meta::getMetaByPage($name, $languageId);
            $page = new \Meta($known ? (int) $known['id_meta'] : null);
            $page->page = $name;
            $page->configurable = 1;
            $page->title = [$languageId => $title];
            $page->description = [$languageId => $description];
            $page->url_rewrite = [$languageId => $address];
            $page->save();
        }
    }
}
