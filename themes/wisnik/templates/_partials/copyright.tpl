{block name='copyright'}
  <p class="shop-credit">
    {$shop.name}, {'Y'|date}.
    {if $language.iso_code === 'pl'}{assign var='maker' value='https://helban.dev'}{else}{assign var='maker' value='https://helban.dev/en/'}{/if}
    {l s='Shop made by [1]helban.dev[/1]' sprintf=['[1]' => "<a href=\"$maker\">", '[/1]' => '</a>'] d='Shop.Theme.Wisnik'}
  </p>
{/block}
