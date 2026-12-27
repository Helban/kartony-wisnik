<section class="business-promo">
  <img src="{$photo_url}" width="2000" height="857" alt="" loading="lazy">
  <div class="container">
    <div class="business-promo__note">
      <h2>{l s='Buying for a business?' d='Modules.Businessaccounts.Shop'}</h2>
      {if $business.status === 'approved'}
        <p>{l s='Your prices are ex. VAT. You can paste a whole order from a spreadsheet, with one product code and quantity per row.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.order_url}">{l s='Order from a list' d='Modules.Businessaccounts.Shop'}</a>
      {else}
        <p>{l s='Apply with your VAT number. Once we approve the account, you see prices ex. VAT and can paste a whole order from a spreadsheet, with one product code and quantity per row.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.register_url}">{l s='Open a trade account' d='Modules.Businessaccounts.Shop'}</a>
        {hook h='displayBusinessAccountEntry'}
      {/if}
    </div>
  </div>
</section>
