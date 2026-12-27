<?php

declare(strict_types=1);

namespace KartonyWisnik\Content;

final class PageSeeder
{
    private const CATEGORY = 1;

    /** @param array{measuring: string, terms: string, privacy: string} $roles slugs of the pages the shop links to */
    public function __construct(private readonly \Language $language, private readonly array $roles, private readonly string $consent)
    {
    }

    /** @return array<string, int> page ids by slug */
    public function seed(string $directory): array
    {
        $languageId = (int) $this->language->id;
        $rows = json_decode((string) file_get_contents($directory . '/pages.json'), true, flags: JSON_THROW_ON_ERROR);
        $slugs = array_column($rows, 'slug');
        $existing = [];
        foreach (\CMS::getCMSPages($languageId, null, false) as $page) {
            if (in_array($page['link_rewrite'], $slugs, true)) {
                $existing[$page['link_rewrite']] = (int) $page['id_cms'];
            } else {
                (new \CMS((int) $page['id_cms']))->delete();
            }
        }

        $ids = [];
        foreach ($rows as $row) {
            $page = new \CMS($existing[$row['slug']] ?? null);
            $page->id_cms_category = self::CATEGORY;
            $page->active = true;
            $page->indexation = true;
            $page->meta_title = [$languageId => $row['title']];
            $page->head_seo_title = [$languageId => ''];
            $page->meta_description = [$languageId => $row['description']];
            $page->link_rewrite = [$languageId => $row['slug']];
            $page->content = [$languageId => ''];
            $page->save();
            $ids[$row['slug']] = (int) $page->id;
        }
        $this->fillIn($directory, $ids);
        $this->askForConsent($ids[$this->roles['privacy']]);
        \Configuration::updateValue('PS_CONDITIONS', 1);
        \Configuration::updateValue('PS_CONDITIONS_CMS_ID', $ids[$this->roles['terms']]);

        return $ids;
    }

    /**
     * Addresses of pages carry their ids, so "{page:terms}" in a file can be replaced only when every page exists.
     *
     * @param array<string, int> $ids
     */
    private function fillIn(string $directory, array $ids): void
    {
        $link = new \Link();
        foreach (glob($directory . '/*.webp') ?: [] as $picture) {
            copy($picture, _PS_IMG_DIR_ . 'cms/' . basename($picture));
        }
        $addresses = ['{img}' => __PS_BASE_URI__ . 'img/cms', '{company}' => (string) parse_url($link->getModuleLink('businessaccounts', 'register'), PHP_URL_PATH)];
        foreach ($ids as $slug => $id) {
            $addresses["{page:$slug}"] = (string) parse_url($link->getCMSLink($id), PHP_URL_PATH);
        }
        foreach ($ids as $slug => $id) {
            $page = new \CMS($id);
            $page->content = [(int) $this->language->id => strtr((string) file_get_contents("$directory/$slug.html"), $addresses)];
            $page->save();
        }
    }

    /** The one-page checkout goes no further without a consent box, and ps_dataprivacy is the module that adds one. */
    private function askForConsent(int $privacyPageId): void
    {
        $sentence = sprintf($this->consent, parse_url((new \Link())->getCMSLink($privacyPageId), PHP_URL_PATH));
        \Configuration::updateValue('CUSTPRIV_MSG_AUTH', [(int) $this->language->id => $sentence], true);
    }
}
