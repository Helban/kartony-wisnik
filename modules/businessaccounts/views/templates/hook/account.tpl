{if $business.status === 'approved'}
  {assign var='account_link' value=['url' => $business.order_url, 'icon' => '&#xE8CC;', 'text' => {l s='Order from a list' d='Modules.Businessaccounts.Shop'}]}
{else}
  {assign var='account_link' value=['url' => $business.register_url, 'icon' => '&#xE853;', 'text' => {l s='Company account' d='Modules.Businessaccounts.Shop'}]}
{/if}
{* The two themes PrestaShop ships with build the tiles of this page from different markup. *}
{if $is_hummingbird}
  <a class="account-menu__link" href="{$account_link.url}">
    <i class="account-menu__icon material-icons" aria-hidden="true">{$account_link.icon nofilter}</i>
    {$account_link.text}
  </a>
{else}
  <a class="col-lg-4 col-md-6 col-sm-6 col-xs-12" id="business-link" href="{$account_link.url}">
    <span class="link-item">
      <i class="material-icons" aria-hidden="true">{$account_link.icon nofilter}</i>
      {$account_link.text}
    </span>
  </a>
{/if}
