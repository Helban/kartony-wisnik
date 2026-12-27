<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

use Symfony\Contracts\Translation\TranslatorInterface;

/** Sentences the script fills in. The endings one, few, many and other are the plural forms of Intl.PluralRules. */
final class FinderWordings
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    /** @return array<string, string> */
    public function all(string $metresPerRoll): array
    {
        $metres = ['%metres%' => $metresPerRoll];

        return [
            'fits' => $this->translator->trans('%size% fits, %slack% cm to spare.', [], 'Modules.Cartonfinder.Shop'),
            'nothing_fits' => $this->translator->trans('We have no carton this big. The largest one is %size% inside.', [], 'Modules.Cartonfinder.Shop'),
            'unreadable' => $this->translator->trans('Type every side in centimetres, for example 27 or 27.5.', [], 'Modules.Cartonfinder.Shop'),
            'locker' => $this->translator->trans('%size% outside. Parcel locker: %locker%.', [], 'Modules.Cartonfinder.Shop'),
            'courier' => $this->translator->trans('%size% outside. Too big for a parcel locker, a courier will take it.', [], 'Modules.Cartonfinder.Shop'),
            'each' => $this->translator->trans('%price% each.', [], 'Modules.Cartonfinder.Shop'),
            'next' => $this->translator->trans('From %quantity% pcs. %price%', [], 'Modules.Cartonfinder.Shop'),
            'lowest' => $this->translator->trans('It does not get any lower.', [], 'Modules.Cartonfinder.Shop'),
            'tape_one' => $this->translator->trans('Paper tape, %number% roll of %metres% m', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_few' => $this->translator->trans('Paper tape, %number% rolls of %metres% m (few)', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_many' => $this->translator->trans('Paper tape, %number% rolls of %metres% m (many)', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_other' => $this->translator->trans('Paper tape, %number% rolls of %metres% m', $metres, 'Modules.Cartonfinder.Shop'),
            'filler_one' => $this->translator->trans('Paper for the empty space (%litres% l a parcel), %number% bag', [], 'Modules.Cartonfinder.Shop'),
            'filler_few' => $this->translator->trans('Paper for the empty space (%litres% l a parcel), %number% bags (few)', [], 'Modules.Cartonfinder.Shop'),
            'filler_many' => $this->translator->trans('Paper for the empty space (%litres% l a parcel), %number% bags (many)', [], 'Modules.Cartonfinder.Shop'),
            'filler_other' => $this->translator->trans('Paper for the empty space (%litres% l a parcel), %number% bags', [], 'Modules.Cartonfinder.Shop'),
            'trouble' => $this->translator->trans('The cart did not answer. Check your connection and try again.', [], 'Modules.Cartonfinder.Shop'),
        ];
    }
}
