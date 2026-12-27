{* The script of Hummingbird reads the product from data-product. *}
<section class="product-text js-product-details" data-product="{$product.embedded_attributes|json_encode}">
  <h2>{l s='Details' d='Shop.Theme.Wisnik'}</h2>
  <dl class="product-facts">
    {if !empty($product.reference_to_display)}
      <div>
        <dt>{l s='Product code' d='Shop.Theme.Wisnik'}</dt>
        <dd>{$product.reference_to_display}</dd>
      </div>
    {/if}
    {foreach from=$product.grouped_features item='feature'}
      {* A range such as "25-40 cm" helps in a filter and only confuses beside the real size. *}
      {if $feature.id_feature != Configuration::get('WISNIK_RANGE_FEATURE')}
        <div>
          <dt>{$feature.name}</dt>
          <dd>{$feature.value|escape:'htmlall'|nl2br nofilter}</dd>
        </div>
      {/if}
    {/foreach}
  </dl>
</section>
