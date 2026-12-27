<form class="demo-company" action="{$demo_company_url}" method="post">
  <input type="hidden" name="token" value="{$static_token}">
  <p>{l s='Only looking around? Come in as a company that is already approved.' d='Modules.Demoguard.Shop'}</p>
  <button class="btn btn-outline-primary" type="submit">{l s='Come in as a company' d='Modules.Demoguard.Shop'}</button>
</form>
