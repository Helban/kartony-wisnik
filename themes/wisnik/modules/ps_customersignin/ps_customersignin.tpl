<a class="shop-account" href="{$urls.pages.my_account}" rel="nofollow">
  <i class="material-icons" aria-hidden="true">&#xE853;</i>
  <span class="shop-account__label">
    {if $customer.is_logged}{l s='My account' d='Shop.Theme.Wisnik'}{else}{l s='Sign in' d='Shop.Theme.Actions'}{/if}
  </span>
</a>
