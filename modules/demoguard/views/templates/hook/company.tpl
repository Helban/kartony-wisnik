<form class="demo-company" action="{$demo_company_url}" method="post">
  <input type="hidden" name="token" value="{$static_token}">
  <p>{l s='Just looking? Sign in as a demo company that is already approved.' d='Modules.Demoguard.Shop'}</p>
  <button class="btn btn-outline-primary" type="submit">{l s='Sign in as a demo company' d='Modules.Demoguard.Shop'}</button>
</form>
