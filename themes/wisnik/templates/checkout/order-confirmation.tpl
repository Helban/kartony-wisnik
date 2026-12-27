{extends file='parent:checkout/order-confirmation.tpl'}

{block name='order_confirmation_header'}
  <div class="order-received">
    {include file='components/page-title-section.tpl' title={l s='We have your order' d='Shop.Theme.Wisnik'}}
    <p>{l s='Order reference: %reference%' d='Shop.Theme.Checkout' sprintf=['%reference%' => $order.details.reference]}</p>
  </div>
{/block}

{* Accounts of this shop are deleted after a day, so there is nothing to save by opening one here. *}
{block name='account_transformation_form'}{/block}
