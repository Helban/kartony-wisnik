<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** Every product on sale that has both sizes filled in. */
final class CartonCatalogue
{
    public function __construct(private readonly \Context $context)
    {
    }

    /** @return list<Carton> from the smallest inside */
    public function all(): array
    {
        $ladders = new PriceLadder($this->context);
        $cartons = [];
        foreach ($this->rows() as $row) {
            $inside = Dimensions::fromText((string) $row['inside']);
            $outside = Dimensions::fromText((string) $row['outside']);
            if ($inside && $outside) {
                $productId = (int) $row['id_product'];
                $cartons[] = new Carton(
                    $productId,
                    (string) $row['name'],
                    $this->context->link->getProductLink($productId),
                    $inside,
                    $outside,
                    $ladders->of($productId),
                );
            }
        }
        usort($cartons, static fn (Carton $a, Carton $b): int => $a->inside->litres() <=> $b->inside->litres());

        return $cartons;
    }

    /** @return list<array{id_product: string, name: string, inside: string, outside: string}> */
    private function rows(): array
    {
        $languageId = (int) $this->context->language->id;
        $shopId = (int) $this->context->shop->id;
        $query = (new \DbQuery())
            ->select('listed.id_product, text.name, inside_text.value AS inside, outside_text.value AS outside')
            ->from('product_shop', 'listed')
            ->innerJoin('product_lang', 'text', "text.id_product = listed.id_product AND text.id_lang = $languageId AND text.id_shop = $shopId")
            ->where("listed.id_shop = $shopId AND listed.active = 1");
        foreach (['inside' => CartonFeatures::INSIDE, 'outside' => CartonFeatures::OUTSIDE] as $side => $setting) {
            $featureId = (int) \Configuration::get($setting);
            $query
                ->innerJoin('feature_product', $side, "$side.id_product = listed.id_product AND $side.id_feature = $featureId")
                ->innerJoin('feature_value_lang', "{$side}_text", "{$side}_text.id_feature_value = $side.id_feature_value AND {$side}_text.id_lang = $languageId");
        }

        return \Db::getInstance()->executeS($query) ?: [];
    }
}
