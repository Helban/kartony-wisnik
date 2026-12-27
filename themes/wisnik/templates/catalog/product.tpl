{extends file='parent:catalog/product.tpl'}

{block name='product_tabs'}
  {if $product.description}
    <section class="product-text">
      <h2>{l s='Description' d='Shop.Theme.Catalog'}</h2>
      <div class="rich-text">{$product.description nofilter}</div>
    </section>
  {/if}
  {include file='catalog/_partials/product-details.tpl'}
{/block}

{block name='hook_display_reassurance'}{/block}

{block name='product_accessories'}
  {if $accessories}
    <section class="product-extras">
      <h2>{l s='Often bought together' d='Shop.Theme.Wisnik'}</h2>
      <div class="products">
        {foreach from=$accessories item='accessory'}
          {include file='catalog/_partials/miniatures/product.tpl' product=$accessory}
        {/foreach}
      </div>
    </section>
  {/if}
{/block}
