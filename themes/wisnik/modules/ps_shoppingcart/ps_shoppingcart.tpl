{* The module replaces .blockcart after every change of the cart. *}
<div class="shop-cart">
  <a
    class="shop-cart__link blockcart"
    href="{$cart_url}"
    rel="nofollow"
    data-refresh-url="{$refresh_url}"
    aria-label="{l s='Basket, %total%, number of items: %number%' sprintf=['%number%' => $cart.products_count, '%total%' => $cart.subtotals.products.value] d='Shop.Theme.Wisnik'}"
  >
    <i class="material-icons shop-cart__icon" aria-hidden="true">&#xE8CC;</i>
    <span class="shop-cart__label">{l s='Cart' d='Shop.Theme.Checkout'}</span>
    <b>{$cart.subtotals.products.value}</b>
  </a>
</div>
