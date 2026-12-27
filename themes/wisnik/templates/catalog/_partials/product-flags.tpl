{* The amount of a reduction would have to be counted from the lowest price of 30 days, which stands next to the price. *}
{if !empty($product.flags)}
  {block name='product_flags'}
    <ul class="product-flags js-product-flags">
      {foreach from=$product.flags item='flag'}
        <li class="badge {$flag.type}">{if $flag.type === 'discount'}{l s='On sale' d='Shop.Theme.Wisnik'}{else}{$flag.label}{/if}</li>
      {/foreach}
    </ul>
  {/block}
{/if}
