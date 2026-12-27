'use strict';

/* The list is required only while its delivery is the chosen one. A hidden required field would block the whole form. */
(() => {
  const sync = () => {
    const list = document.querySelector('#locker-point');
    if (!list) return;
    const delivery = document.querySelector(`[name^="delivery_option"][value="${list.dataset.delivery}"]`);
    list.required = Boolean(delivery?.checked);
  };

  document.addEventListener('change', sync);
  ['opcCarriersUpdated', 'opcCarrierSelected', 'updatedDeliveryForm'].forEach((change) => {
    window.prestashop?.on(change, () => setTimeout(sync));
  });
  sync();
})();
