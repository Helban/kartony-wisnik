<form class="blik-form" action="{$blik_action}" method="post">
  <input type="hidden" name="token" value="{$static_token}">
  <input type="hidden" name="attempt" value="{$blik_attempt}">
  <p>{l s='This is a test payment. Type any six digits, for example 123456. Do not open the app of your bank, no money will leave your account.' d='Modules.Sandboxblik.Shop'}</p>
  <label for="blik-code">{l s='BLIK code' d='Modules.Sandboxblik.Shop'}</label>
  <input class="form-control" id="blik-code" name="blik_code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="\s*(\d\s*){ldelim}6{rdelim}" placeholder="123 456" required>
</form>
