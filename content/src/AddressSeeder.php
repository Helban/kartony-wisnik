<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** Friendly addresses of module pages, the ones the panel keeps under "SEO and URLs". */
final class AddressSeeder
{
    private const PAGES = [
        'module-businessaccounts-register' => [
            'konto-firmowe',
            'Konto firmowe',
            'Załóż konto z NIP-em, zobacz ceny netto i zamawiaj z arkusza.',
        ],
        'module-businessaccounts-order' => ['zamowienie-z-listy', 'Zamówienie z listy', 'Wklej symbole i liczby sztuk z arkusza albo dodaj plik CSV.'],
    ];

    public function __construct(private readonly \Language $language)
    {
    }

    public function seed(): void
    {
        $languageId = (int) $this->language->id;
        foreach (self::PAGES as $name => [$address, $title, $description]) {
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
