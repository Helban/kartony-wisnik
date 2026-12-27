{* The parent hides the number of pieces and the totals on a phone. The attributes data-ps-* are read by its script. *}
<div id="blockcart-modal" class="blockcart-modal modal fade" tabindex="-1" role="dialog" aria-labelledby="blockcart-modal-title" aria-hidden="true" data-ps-ref="blockcart-modal">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <p class="blockcart-modal__title h2 modal-title" id="blockcart-modal-title">{l s='Added to your cart' d='Shop.Theme.Checkout'}</p>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{l s='Close' d='Shop.Theme.Global'}"></button>
        <p class="visually-hidden" aria-live="polite" role="status" data-ps-target="blockcart-modal-status" data-ps-data="{l s='%product_name% has been added to your cart.' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Checkout'}"></p>
      </div>
      <div class="modal-body added-product">
        {if $product.default_image}
          <img src="{$product.default_image.medium.url}" width="160" height="120" alt="">
        {/if}
        <div>
          <p class="added-product__name">{$product.name}</p>
          <p>{l s='%quantity% pcs. × %price% = %total%' sprintf=['%quantity%' => $product.cart_quantity, '%price%' => $product.price, '%total%' => $product.total] d='Shop.Theme.Wisnik'}</p>
          <p>{l s='The whole cart: %total%' sprintf=['%total%' => $cart.subtotals.products.value] d='Shop.Theme.Wisnik'}</p>
        </div>
        {hook h='displayCartModalContent' product=$product}
      </div>
      <div class="modal-footer added-product__next">
        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">{l s='Continue shopping' d='Shop.Theme.Actions'}</button>
        <a href="{$cart_url}" class="btn btn-primary">{l s='Go to the cart' d='Shop.Theme.Wisnik'}</a>
        {hook h='displayCartModalFooter' product=$product}
      </div>
    </div>
  </div>
</div>
