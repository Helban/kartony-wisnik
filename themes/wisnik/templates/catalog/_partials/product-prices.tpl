{* "lowest_price" comes from the pricenotes module. *}
{if $product.show_price}
  <div
    class="price js-product-prices"
    data-currency="{$currency.iso_code}"
    data-locale="{$language.locale}"
    data-total="{l s='%quantity% pcs. cost %total%' d='Shop.Theme.Wisnik'}"
  >
    {hook h='displayProductPriceBlock' product=$product type='before_price'}
    <p class="price__line">
      <span class="visually-hidden">{l s='Price: ' d='Shop.Theme.Catalog'}</span>
      <b class="price__amount">{$product.price}</b>
      {if $product.has_discount}
        <s><span class="visually-hidden">{l s='Regular price: ' d='Shop.Theme.Catalog'}</span>{$product.regular_price}</s>
      {/if}
      <span class="price__unit">
        {if $configuration.display_prices_tax_incl}{l s='per piece, with VAT' d='Shop.Theme.Wisnik'}{else}{l s='per piece, without VAT' d='Shop.Theme.Wisnik'}{/if}
      </span>
    </p>
    <p class="price__total" aria-live="polite"></p>
    {if !empty($product.lowest_price)}
      <p class="price__lowest">{l s='Lowest price of the 30 days before the reduction: %price%' sprintf=['%price%' => $product.lowest_price] d='Shop.Theme.Wisnik'}</p>
    {/if}
    {hook h='displayProductPriceBlock' product=$product type='after_price'}
  </div>
{/if}
