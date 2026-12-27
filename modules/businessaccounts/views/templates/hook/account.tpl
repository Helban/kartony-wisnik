{if $business.status === 'approved'}
  <a class="account-menu__link col-lg-4 col-md-6 col-sm-6 col-xs-12" href="{$business.order_url}">
    <span class="link-item"><i class="account-menu__icon material-icons" aria-hidden="true">&#xE8CC;</i> {l s='Order from a list' d='Modules.Businessaccounts.Shop'}</span>
  </a>
{else}
  <a class="account-menu__link col-lg-4 col-md-6 col-sm-6 col-xs-12" href="{$business.register_url}">
    <span class="link-item"><i class="account-menu__icon material-icons" aria-hidden="true">&#xE853;</i> {l s='Company account' d='Modules.Businessaccounts.Shop'}</span>
  </a>
{/if}
