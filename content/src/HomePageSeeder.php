<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

/** What the owner edits in the panel of the core modules: the menu, the departments on the home page and the footer. */
final class HomePageSeeder
{
    private const FOOTER = [
        'Pomoc' => ['jak-zmierzyc', 'dostawa-i-platnosc', 'zwroty-i-reklamacje'],
        'Sklep' => ['o-tym-sklepie', 'regulamin', 'polityka-prywatnosci'],
    ];

    public function __construct(private readonly \Language $language, private readonly string $directory)
    {
    }

    /**
     * @param array<string, int> $categories
     * @param array<string, int> $pages
     */
    public function seed(array $categories, array $pages): void
    {
        $menu = array_map(static fn (int $id): string => 'CAT' . $id, array_values($categories));
        $menu[] = 'LNK' . $this->addMenuLink('Dla firm', (string) parse_url((new \Link())->getModuleLink('businessaccounts', 'register'), PHP_URL_PATH));
        \Configuration::updateValue('MOD_BLOCKTOPMENU_ITEMS', implode(',', $menu));
        $this->placeDepartments($categories);
        $this->linkFooter($categories, $pages);
    }

    private function addMenuLink(string $label, string $address): int
    {
        $db = \Db::getInstance();
        $db->delete('linksmenutop');
        $db->delete('linksmenutop_lang');
        $shopId = (int) \Configuration::get('PS_SHOP_DEFAULT');
        $db->insert('linksmenutop', ['id_shop' => $shopId, 'new_window' => 0]);
        $id = (int) $db->Insert_ID();
        $db->insert('linksmenutop_lang', [
            'id_linksmenutop' => $id,
            'id_lang' => (int) $this->language->id,
            'id_shop' => $shopId,
            'label' => pSQL($label),
            'link' => pSQL($address),
        ]);

        return $id;
    }

    /** @param array<string, int> $categories */
    private function placeDepartments(array $categories): void
    {
        foreach (glob($this->directory . '/*.webp') ?: [] as $photo) {
            copy($photo, _PS_IMG_DIR_ . 'cms/' . basename($photo));
        }
        $replacements = ['{img}' => __PS_BASE_URI__ . 'img/cms'];
        $link = new \Link();
        foreach ($categories as $key => $id) {
            $replacements["{url:$key}"] = parse_url($link->getCategoryLink($id), PHP_URL_PATH);
        }
        require_once _PS_MODULE_DIR_ . 'ps_customtext/classes/CustomText.php';
        $shopId = (int) \Configuration::get('PS_SHOP_DEFAULT');
        $text = new \CustomText((int) \CustomText::getCustomTextIdByShop($shopId) ?: null);
        $text->text = [(int) $this->language->id => strtr((string) file_get_contents($this->directory . '/departments.html'), $replacements)];
        $text->save();
    }

    /**
     * @param array<string, int> $categories
     * @param array<string, int> $pages
     */
    private function linkFooter(array $categories, array $pages): void
    {
        $db = \Db::getInstance();
        foreach (['link_block', 'link_block_lang', 'link_block_shop'] as $table) {
            $db->delete($table);
        }
        $this->addBlock('Kupuj', 0, ['category' => array_map(strval(...), array_values($categories))]);
        $position = 1;
        foreach (self::FOOTER as $title => $slugs) {
            $links = ['cms' => array_map(static fn (string $slug): string => (string) $pages[$slug], $slugs)];
            if ($title === 'Pomoc') {
                $links['static'] = ['contact'];
            }
            $company = ['title' => 'Konto firmowe', 'url' => (new \Link())->getModuleLink('businessaccounts', 'register')];
            $this->addBlock($title, $position++, $links, $title === 'Sklep' ? [$company] : []);
        }
    }

    /**
     * @param array<string, list<string>> $links
     * @param list<array{title: string, url: string}> $customLinks
     */
    private function addBlock(string $title, int $position, array $links, array $customLinks = []): void
    {
        $db = \Db::getInstance();
        $db->insert('link_block', [
            'id_hook' => (int) \Hook::getIdByName('displayFooter'),
            'position' => $position,
            'content' => pSQL((string) json_encode($links + ['cms' => [], 'product' => [], 'static' => [], 'category' => []])),
        ]);
        $id = (int) $db->Insert_ID();
        $db->insert('link_block_lang', [
            'id_link_block' => $id,
            'id_lang' => (int) $this->language->id,
            'name' => pSQL($title),
            'custom_content' => pSQL((string) json_encode($customLinks)),
        ]);
        $db->insert('link_block_shop', ['id_link_block' => $id, 'id_shop' => (int) \Configuration::get('PS_SHOP_DEFAULT'), 'position' => $position]);
    }
}
