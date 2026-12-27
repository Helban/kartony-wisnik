<form action="{$card_action}" method="post">
  <input type="hidden" name="token" value="{$static_token}">
  <input type="hidden" name="attempt" value="{$card_attempt}">
  <p>{l s='This is a test payment. You pay on the next page, which belongs to Stripe. Enter the test card number 4242 4242 4242 4242, any future expiry date and any three-digit security code. No money will leave any account.' d='Modules.Sandboxcard.Shop'}</p>
</form>
