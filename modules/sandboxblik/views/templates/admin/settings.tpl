<form class="panel" method="post">
  <h3>{l s='Stripe sandbox' d='Modules.Sandboxblik.Admin'}</h3>
  <p>{if $has_key}{l s='A test key is saved. Paste another one to replace it.' d='Modules.Sandboxblik.Admin'}{else}{l s='BLIK shows up in the checkout once you paste a test key.' d='Modules.Sandboxblik.Admin'}{/if}</p>
  <div class="form-group">
    <label for="stripe_key">{l s='Secret test key' d='Modules.Sandboxblik.Admin'}</label>
    <input class="form-control" id="stripe_key" name="stripe_key" type="password" autocomplete="off" placeholder="sk_test_...">
  </div>
  <button class="btn btn-primary" type="submit" name="submitSandboxblik" value="1">{l s='Save' d='Modules.Sandboxblik.Admin'}</button>
</form>
