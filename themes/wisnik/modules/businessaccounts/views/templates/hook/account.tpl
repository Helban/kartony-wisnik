<a class="account-menu__link" href="{if $business.status === 'approved'}{$business.order_url}{else}{$business.register_url}{/if}">
  <i class="account-menu__icon material-icons" aria-hidden="true">{if $business.status === 'approved'}&#xE8CC;{else}&#xE853;{/if}</i>
  {if $business.status === 'approved'}{l s='Order from a list' d='Modules.Businessaccounts.Shop'}{else}{l s='Company account' d='Modules.Businessaccounts.Shop'}{/if}
</a>
