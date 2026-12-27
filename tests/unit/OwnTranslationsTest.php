<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use KartonyWisnik\CartonFinder\OwnTranslations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

final class OwnTranslationsTest extends TestCase
{
    private const DOMAIN = 'ModulesCartonfinderAdmin';

    public function testATranslatorThatDoesNotKnowTheModuleGetsItsWordings(): void
    {
        $translator = new Translator('pl-PL');

        OwnTranslations::load($translator);

        self::assertSame('A, mała', $translator->trans('Small', [], self::DOMAIN));
    }

    public function testAWordingChangedInThePanelStays(): void
    {
        $translator = new Translator('pl-PL');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['Small' => 'A, najmniejsza'], 'pl-PL', self::DOMAIN);

        OwnTranslations::load($translator);

        self::assertSame('A, najmniejsza', $translator->trans('Small', [], self::DOMAIN));
    }
}
