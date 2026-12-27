<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** The setup of the finder: its script does the counting, so it gets sizes, prices and wordings at once. */
final class FinderPresenter
{
    /** The carton on the picture that stands in for the 3D one. */
    private const SIZE_ON_PICTURE = '30 × 20 × 15 cm';

    /** @param \Closure(?Locker): string $lockerLabel */
    public function __construct(private readonly \Context $context, private readonly \Closure $lockerLabel)
    {
    }

    /**
     * @param list<Carton> $cartons
     * @param array<string, string> $texts
     * @param array<string, string> $scene addresses of what the 3D carton is made of
     *
     * @return array<string, mixed>
     */
    public function present(array $cartons, array $texts, array $scene): array
    {
        $ladders = new PriceLadder($this->context);

        return [
            'locale' => $this->context->language->locale,
            'currency' => $this->context->currency->iso_code,
            'cart' => ['url' => $this->context->link->getPageLink('cart', true), 'token' => \Tools::getToken(false)],
            'cartons' => array_map(fn (Carton $carton): array => [
                'id' => $carton->productId,
                'url' => $carton->url,
                'photo' => $carton->photo,
                'isOnPicture' => $carton->inside->label() === self::SIZE_ON_PICTURE,
                'inside' => $carton->inside->sides(),
                'size' => $carton->inside->label(),
                'outside' => $carton->outside->label(),
                'locker' => $carton->locker() ? ($this->lockerLabel)($carton->locker()) : null,
                'ladder' => $carton->ladder,
            ], $cartons),
            'tape' => ExtraProduct::Tape->present($ladders),
            'filler' => ExtraProduct::Filler->present($ladders),
            'texts' => $texts,
            'scene' => $scene,
        ];
    }
}
