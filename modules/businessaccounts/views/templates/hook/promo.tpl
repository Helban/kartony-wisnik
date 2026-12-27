<section class="business-promo">
  <img src="{$photo_url}" width="2000" height="857" alt="" loading="lazy">
  <div class="container">
    <div class="business-promo__note">
      <h2>{l s='Ordering for a company?' d='Modules.Businessaccounts.Shop'}</h2>
      {if $business.status === 'approved'}
        <p>{l s='You see net prices. Paste a whole order from a spreadsheet: a symbol and a number of pieces in each row.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.order_url}">{l s='Order from a list' d='Modules.Businessaccounts.Shop'}</a>
      {else}
        <p>{l s='Give your tax number and open an account. Once it is approved you see net prices and paste a whole order from a spreadsheet: a symbol and a number of pieces in each row.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.register_url}">{l s='Open a company account' d='Modules.Businessaccounts.Shop'}</a>
        {hook h='displayBusinessAccountEntry'}
      {/if}
    </div>
  </div>
</section>
