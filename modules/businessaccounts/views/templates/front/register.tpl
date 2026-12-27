{extends file='page.tpl'}

{block name='page_title'}{l s='Company account' d='Modules.Businessaccounts.Shop'}{/block}

{block name='page_content'}
  <div class="business-page">
    <section class="business-page__main">
      {if $business.status === 'approved'}
        <p class="business-state">{l s='Your account is approved. You see net prices in the whole shop.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$business.order_url}">{l s='Order from a list' d='Modules.Businessaccounts.Shop'}</a>
      {elseif $business.status === 'waiting'}
        <p class="business-state">{l s='We have your application. Until it is approved you can shop at retail prices.' d='Modules.Businessaccounts.Shop'}</p>
        <a class="btn btn-primary" href="{$urls.pages.index}">{l s='Go shopping' d='Modules.Businessaccounts.Shop'}</a>
      {else}
        {if $business.status === 'rejected'}
          <p class="business-state">{l s='We could not approve the previous application. Correct the details and send it again.' d='Modules.Businessaccounts.Shop'}</p>
        {/if}
        <form class="business-form" action="{$business.register_url}" method="post" novalidate>
          <input type="hidden" name="token" value="{$static_token}">
          {include file='module:businessaccounts/views/templates/front/field.tpl' name='nip' label={l s='Tax number (NIP)' d='Modules.Businessaccounts.Shop'} autocomplete='off' inputmode='numeric' hint={l s='Ten digits, with or without dashes.' d='Modules.Businessaccounts.Shop'}}
          {include file='module:businessaccounts/views/templates/front/field.tpl' name='company' label={l s='Name of the company' d='Modules.Businessaccounts.Shop'} autocomplete='organization'}
          {if !$customer.is_logged}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='firstname' label={l s='First name' d='Shop.Forms.Labels'} autocomplete='given-name'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='lastname' label={l s='Last name' d='Shop.Forms.Labels'} autocomplete='family-name'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='email' label={l s='Email' d='Shop.Forms.Labels'} type='email' autocomplete='email'}
            {include file='module:businessaccounts/views/templates/front/field.tpl' name='password' label={l s='Password' d='Shop.Forms.Labels'} type='password' autocomplete='new-password' hint={l s='At least 8 characters.' d='Modules.Businessaccounts.Shop'}}
          {/if}
          <button class="btn btn-primary" type="submit" name="submitApplication" value="1">{l s='Send the application' d='Modules.Businessaccounts.Shop'}</button>
        </form>
      {/if}
    </section>

    <aside class="business-page__aside">
      <h2>{l s='What a company gets' d='Modules.Businessaccounts.Shop'}</h2>
      <ul>
        <li>{l s='Net prices in the whole shop and the gross total in the cart.' d='Modules.Businessaccounts.Shop'}</li>
        <li>{l s='A lower price of a piece and one more step for the largest quantities.' d='Modules.Businessaccounts.Shop'}</li>
        <li>{l s='A whole order pasted from a spreadsheet or sent as a CSV file.' d='Modules.Businessaccounts.Shop'}</li>
      </ul>
      <p>{l s='We check that the number is correct, but we do not ask any office about it. Somebody from the shop approves the account.' d='Modules.Businessaccounts.Shop'}</p>
      {hook h='displayBusinessAccountEntry'}
    </aside>
  </div>
{/block}
