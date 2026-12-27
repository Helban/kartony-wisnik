<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * PrestaShop 8 puts its translations together before it unpacks the ZIP of a module, so whatever the module names while it
 * is being installed would stay in English. PrestaShop 9.2 does this by itself.
 */
final class OwnTranslations
{
    public static function load(TranslatorBagInterface $translator): void
    {
        foreach (glob(dirname(__DIR__) . '/translations/*/*.xlf') ?: [] as $file) {
            [$domain, $locale] = explode('.', basename($file));
            $translator->getCatalogue($locale)->addCatalogue((new XliffFileLoader())->load($file, $locale, $domain));
        }
    }
}
