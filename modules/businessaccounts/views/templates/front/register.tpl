{extends file='page.tpl'}

{block name='page_title'}{l s='Trade account' d='Modules.Businessaccounts.Shop'}{/block}

{block name='page_content'}
  <div class="business-page">
    <section class="business-page__main">
      {if $business.status === 'approved'}
        <p class="business-state">{l s='Your account is approved. All prices in the shop are now ex. VAT.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.order_url}">{l s='Order from a list' d='Modules.Businessaccounts.Shop'}</a>
      {elseif $business.status === 'waiting'}
        <p class="business-state">{l s='We have your application. Until we approve it, you can shop at retail prices.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$urls.pages.index}">{l s='Go shopping' d='Modules.Businessaccounts.Shop'}</a>
      {else}
        {if $business.status === 'rejected'}
          <p class="business-state">{l s='We couldn\'t approve your last application. Check the details and send it again.' d='Modules.Businessaccounts.Shop'}</p>
        {/if}
        <form class="business-form" action="{$business.register_url}" method="post" novalidate>
          <input type="hidden" name="token" value="{$static_token}">
          {if $tax_country === 'GB'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='tax_number' label={l s='VAT number' d='Modules.Businessaccounts.Shop'} autocomplete='off' hint={l s='Nine digits, with or without GB.' d='Modules.Businessaccounts.Shop'}}
          {elseif $tax_country === ''}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='tax_number' label={l s='Tax number' d='Modules.Businessaccounts.Shop'} autocomplete='off'}
          {else}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='tax_number' label={l s='Tax number (NIP)' d='Modules.Businessaccounts.Shop'} autocomplete='off' inputmode='numeric' hint={l s='Ten digits, with or without dashes.' d='Modules.Businessaccounts.Shop'}}
          {/if}
          {include file='module:businessaccounts/views/templates/front/field.tpl' name='company' label={l s='Company name' d='Modules.Businessaccounts.Shop'} autocomplete='organization'}
          {if !$customer.is_logged}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='firstname' label={l s='First name' d='Shop.Forms.Labels'} autocomplete='given-name'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='lastname' label={l s='Last name' d='Shop.Forms.Labels'} autocomplete='family-name'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='email' label={l s='Email' d='Shop.Forms.Labels'} type='email' autocomplete='email'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='password' label={l s='Password' d='Shop.Forms.Labels'} type='password' autocomplete='new-password' hint={l s='At least 8 characters.' d='Modules.Businessaccounts.Shop'}}
          {/if}
          <button class="btn btn-primary" type="submit" name="submitApplication" value="1">{l s='Apply' d='Modules.Businessaccounts.Shop'}</button>
        </form>
      {/if}
    </section>

    <aside class="business-page__aside">
      <h2>{l s='What you get with a trade account' d='Modules.Businessaccounts.Shop'}</h2>
      <ul>
        <li>{l s='Prices ex. VAT across the shop, with VAT added in the basket.' d='Modules.Businessaccounts.Shop'}</li>
        <li>{l s='Lower prices, and one more price break for the largest orders.' d='Modules.Businessaccounts.Shop'}</li>
        <li>{l s='A whole order pasted from a spreadsheet or uploaded as a CSV file.' d='Modules.Businessaccounts.Shop'}</li>
      </ul>
      {if $tax_country === ''}
        <p>{l s='Someone from the shop checks the number and approves each account.' d='Modules.Businessaccounts.Shop'}</p>
      {else}
        <p>{l s='We check that the digits of the number add up, but we don\'t look it up with HMRC. Someone from the shop approves each account.' d='Modules.Businessaccounts.Shop'}</p>
      {/if}
      {hook h='displayBusinessAccountEntry'}
    </aside>
  </div>
{/block}
