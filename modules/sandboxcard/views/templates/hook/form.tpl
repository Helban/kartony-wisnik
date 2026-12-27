<form action="{$card_action}" method="post">
  <input type="hidden" name="token" value="{$static_token}">
  <input type="hidden" name="attempt" value="{$card_attempt}">
  <p>{l s='This is a test payment. You pay on the next page, which belongs to Stripe. Type the test card 4242 4242 4242 4242, any later date and any three digits. No money will leave any account.' d='Modules.Sandboxcard.Shop'}</p>
</form>
