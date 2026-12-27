{block name='header_nav'}
  {capture name='header_banner'}{hook h='displayBanner'}{/capture}
  {if $smarty.capture.header_banner}
    <div class="shop-notice">{$smarty.capture.header_banner nofilter}</div>
  {/if}
{/block}

{block name='header_bottom'}
  <div class="shop-header container">
    {if $shop.logo_details}
      {renderLogo}
    {/if}
    {hook h='displayTop'}
  </div>
{/block}
