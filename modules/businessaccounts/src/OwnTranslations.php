<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * PrestaShop 8 puts its translations together before it knows about a module that has just been unpacked, so whatever the
 * module saves at that time would stay in English. PrestaShop 9.2 loads them first.
 */
final class OwnTranslations
{
    /** Adds only what is missing: a wording changed in the panel stays as it is. */
    public static function load(TranslatorBagInterface $translator): void
    {
        foreach (glob(dirname(__DIR__) . '/translations/*/*.xlf') ?: [] as $file) {
            [$domain, $locale] = explode('.', basename($file));
            $catalogue = $translator->getCatalogue($locale);
            if (!in_array($domain, $catalogue->getDomains(), true)) {
                $catalogue->addCatalogue((new XliffFileLoader())->load($file, $locale, $domain));
            }
        }
    }
}
