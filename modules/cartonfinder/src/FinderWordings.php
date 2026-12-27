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
            'fits' => $this->translator->trans('%size% fits, with %slack% to spare.', [], 'Modules.Cartonfinder.Shop'),
            'nothing_fits' => $this->translator->trans('We have no box this big. The largest is %size% inside.', [], 'Modules.Cartonfinder.Shop'),
            'unreadable' => $this->translator->trans('Enter each side as a number, for example 27 or 27.5.', [], 'Modules.Cartonfinder.Shop'),
            'locker' => $this->translator->trans('%size% outside. Parcel locker: %locker%.', [], 'Modules.Cartonfinder.Shop'),
            'courier' => $this->translator->trans('%size% outside. Too big for a parcel locker, so it goes by courier.', [], 'Modules.Cartonfinder.Shop'),
            'each' => $this->translator->trans('%price% each.', [], 'Modules.Cartonfinder.Shop'),
            'next' => $this->translator->trans('%price% each from %quantity%.', [], 'Modules.Cartonfinder.Shop'),
            'lowest' => $this->translator->trans('That is the lowest price.', [], 'Modules.Cartonfinder.Shop'),
            'tape_one' => $this->translator->trans('Paper tape, %number% roll of %metres% m', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_few' => $this->translator->trans('Paper tape, %number% rolls of %metres% m (few)', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_many' => $this->translator->trans('Paper tape, %number% rolls of %metres% m (many)', $metres, 'Modules.Cartonfinder.Shop'),
            'tape_other' => $this->translator->trans('Paper tape, %number% rolls of %metres% m', $metres, 'Modules.Cartonfinder.Shop'),
            'filler_one' => $this->translator->trans('Shredded paper for the gaps (%litres% l a box), %number% bag', [], 'Modules.Cartonfinder.Shop'),
            'filler_few' => $this->translator->trans('Shredded paper for the gaps (%litres% l a box), %number% bags (few)', [], 'Modules.Cartonfinder.Shop'),
            'filler_many' => $this->translator->trans('Shredded paper for the gaps (%litres% l a box), %number% bags (many)', [], 'Modules.Cartonfinder.Shop'),
            'filler_other' => $this->translator->trans('Shredded paper for the gaps (%litres% l a box), %number% bags', [], 'Modules.Cartonfinder.Shop'),
            'trouble' => $this->translator->trans('We couldn\'t update your basket. Check your connection and try again.', [], 'Modules.Cartonfinder.Shop'),
        ];
    }
}
