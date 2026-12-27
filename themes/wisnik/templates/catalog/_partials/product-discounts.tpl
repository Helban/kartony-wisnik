{* "price_tiers" comes from the pricenotes module. *}
<section class="tiers js-product-discounts" {if empty($product.price_tiers)}hidden{/if}>
  {if !empty($product.price_tiers)}
    <table class="tiers__table">
      <caption class="tiers__title">{l s='The more pieces, the lower the price' d='Shop.Theme.Wisnik'}</caption>
      <thead>
        <tr>
          <th scope="col">{l s='Quantity' d='Shop.Theme.Catalog'}</th>
          <th scope="col">{l s='Price of a piece' d='Shop.Theme.Wisnik'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$product.price_tiers item='tier' name='tiers'}
          {$next = $product.price_tiers[$smarty.foreach.tiers.iteration]|default:null}
          <tr data-from="{$tier.from}" data-amount="{$tier.amount}" {if $product.quantity_wanted >= $tier.from && (!$next || $product.quantity_wanted < $next.from)}aria-current="true"{/if}>
            <td>{l s='from %quantity%' sprintf=['%quantity%' => $tier.from] d='Shop.Theme.Wisnik'}</td>
            <td>{$tier.price}</td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {/if}
</section>
