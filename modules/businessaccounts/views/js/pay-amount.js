'use strict';

/*
 * The one-page checkout writes on its button the total as the customer group sees it, which for a company is the one
 * without tax. The button has to say what will be paid. The observer comes after every rewrite of the checkout, and the
 * checkout has refreshed prestashop.cart by then. A total nobody knows is left out.
 */
(() => {
  const amount = document.querySelector('#opc-pay-amount');
  if (!amount) return;

  const showWithTax = () => {
    const toPay = window.prestashop?.cart?.totals?.total_including_tax?.value ?? '';
    if (amount.textContent !== toPay) amount.textContent = toPay;
  };

  new MutationObserver(showWithTax).observe(amount, { childList: true, characterData: true, subtree: true });
  showWithTax();
})();
