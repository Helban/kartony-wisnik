{* The markup of Classic. A theme made from Hummingbird has its own copy of this file. *}
<a class="col-lg-4 col-md-6 col-sm-6 col-xs-12" id="business-link" href="{if $business.status === 'approved'}{$business.order_url}{else}{$business.register_url}{/if}">
  <span class="link-item">
    <i class="material-icons" aria-hidden="true">{if $business.status === 'approved'}&#xE8CC;{else}&#xE853;{/if}</i>
    {if $business.status === 'approved'}{l s='Order from a list' d='Modules.Businessaccounts.Shop'}{else}{l s='Company account' d='Modules.Businessaccounts.Shop'}{/if}
  </span>
</a>
