{* "price_tiers" and "lowest_price" come from the pricenotes module. *}
{$componentName = 'product-miniature'}

{block name='product_miniature_item'}
  <article class="card-product {$componentName} js-{$componentName}" data-id-product="{$product.id_product}" data-id-product-attribute="{$product.id_product_attribute}">
    <a class="card-product__link" href="{$product.url}">
      <span class="card-product__photo">
        {if $product.cover}
          <img
            src="{$product.cover.bySize.default_xl.url}"
            srcset="{$product.cover.bySize.default_lg.url} 336w, {$product.cover.bySize.default_xl.url} 400w, {$product.cover.bySize.product_main.url} 720w"
            sizes="(min-width: 1200px) 320px, (min-width: 768px) 33vw, 50vw"
            width="400"
            height="300"
            alt=""
            loading="{if isset($eager_images, $position) && $position < $eager_images}eager{else}lazy{/if}"
          >
        {/if}
      </span>
      <span class="card-product__name">{$product.name}</span>
    </a>

    {foreach from=$product.grouped_features item='feature'}
      {* Escaped here, because a wording prints its values as they are. *}
      {$value = "<span>`$feature.value|escape:'htmlall'`</span>"}
      {if $feature.id_feature == Configuration::get('CARTONFINDER_FEATURE_OUTSIDE')}
        <p class="card-product__note">{l s='outside %size%' sprintf=['%size%' => $value] d='Shop.Theme.Wisnik'}</p>
      {elseif $feature.id_feature == Configuration::get('CARTONFINDER_FEATURE_LOCKER')}
        {$courier_only = {l s='courier only' d='Modules.Cartonfinder.Admin'}}
        <p class="card-product__note">
          {if $feature.value === $courier_only}
            {l s='Too large for a parcel locker' d='Shop.Theme.Wisnik'}
          {else}
            {l s='Parcel locker: %locker%' sprintf=['%locker%' => $value] d='Shop.Theme.Wisnik'}
          {/if}
        </p>
      {/if}
    {/foreach}

    {if $product.show_price}
      <p class="card-product__price">
        <b>{$product.price}</b>
        {if $product.has_discount}
          <s><span class="visually-hidden">{l s='Regular price' d='Shop.Theme.Catalog'}</span> {$product.regular_price}</s>
        {/if}
        {if !empty($product.price_tiers)}
          {$cheapest = $product.price_tiers|end}
          <span>{l s='from %quantity% pcs. %price%' sprintf=['%quantity%' => $cheapest.from, '%price%' => $cheapest.price] d='Shop.Theme.Wisnik'}</span>
        {/if}
      </p>
      {if !empty($product.lowest_price)}
        <p class="card-product__lowest">{l s='Lowest price of the 30 days before the reduction: %price%' sprintf=['%price%' => $product.lowest_price] d='Shop.Theme.Wisnik'}</p>
      {/if}
    {/if}

    {if $product.add_to_cart_url}
      <form class="card-product__form" action="{$urls.pages.cart}" method="post">
        <input type="hidden" name="id_product" value="{$product.id_product}">
        <input type="hidden" name="token" value="{$static_token}">
        <label class="visually-hidden" for="quantity_{$product.id_product}">{l s='Quantity of %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Wisnik'}</label>
        <input class="card-product__quantity" id="quantity_{$product.id_product}" type="number" name="qty" min="{$product.minimal_quantity}" value="{$product.minimal_quantity}" inputmode="numeric">
        <button class="btn btn-primary" type="submit" data-button-action="add-to-cart" data-ps-ref="add-to-cart">
          <span class="card-product__add">{l s='Add to cart' d='Shop.Theme.Actions'}</span>
          <span class="card-product__add-short">{l s='Add' d='Shop.Theme.Actions'}</span>
        </button>
      </form>
    {/if}
  </article>
{/block}
