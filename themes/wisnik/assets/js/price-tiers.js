'use strict';

/* The price follows the quantity before anything is sent: the tiers are already in the page. */
(() => {
  const quantityField = () => document.querySelector('#quantity_wanted');

  const showPrice = () => {
    const tiers = [...document.querySelectorAll('.tiers [data-from]')];
    const quantity = parseInt(quantityField()?.value, 10);
    if (!tiers.length || !(quantity > 0)) return;

    const reached = tiers.filter((tier) => Number(tier.dataset.from) <= quantity).pop() ?? tiers[0];
    tiers.forEach((tier) => tier.toggleAttribute('aria-current', tier === reached));

    const { currency, locale, total: totalLabel } = document.querySelector('.price').dataset;
    const money = new Intl.NumberFormat(locale, { style: 'currency', currency });
    const each = Number(reached.dataset.amount);
    document.querySelector('.price__amount').textContent = money.format(each);
    const regular = document.querySelector('.price s');
    if (regular) regular.hidden = reached !== tiers[0];
    document.querySelector('.price__total').textContent = quantity > 1
      ? totalLabel.replace('%quantity%', quantity).replace('%total%', money.format(each * quantity))
      : '';
  };

  document.addEventListener('input', (event) => {
    if (event.target === quantityField()) showPrice();
  });
  document.addEventListener('change', (event) => {
    if (event.target === quantityField()) showPrice();
  });
  // The buttons of Hummingbird change the field from a script, which raises no event of its own.
  document.addEventListener('click', (event) => {
    if (event.target.closest('.product-quantity .js-increment-button, .product-quantity .js-decrement-button')) {
      requestAnimationFrame(showPrice);
    }
  });
  window.prestashop?.on('updatedProduct', showPrice);
  showPrice();
})();
