'use strict';

/* Made-up details for the checkout, so that nobody has to give their own to a demo shop. */
(() => {
  const DETAILS = {
    firstname: 'Anna',
    lastname: 'Pokazowa',
    address1: 'ul. Zmyślona 12',
    postcode: '00-001',
    city: 'Warszawa',
    phone: '500100200',
  };
  const form = document.querySelector('#opc-form');
  // The windows for editing an address repeat the names of the fields.
  const visible = (name) => [...form.querySelectorAll(`[name="${name}"]`)].find((field) => field.offsetParent !== null);
  if (!form || !visible('email')) return;

  const type = (field, text) => {
    if (!field || field.value) return;
    field.value = text;
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
    field.dispatchEvent(new Event('blur', { bubbles: true }));
  };

  const button = Object.assign(document.createElement('button'), {
    type: 'button',
    className: 'demo-fill btn btn-outline-primary',
    textContent: window.demoguard.fill,
  });
  button.addEventListener('click', () => {
    type(visible('email'), `anna.pokazowa.${Date.now().toString(36)}@example.com`);
    Object.entries(DETAILS).forEach(([name, text]) => type(visible(name), text));
    // Nobody ticks a consent for a customer, and nothing further shows up without it.
    const consent = [...form.querySelectorAll('.js-opc-contact-section [type="checkbox"][required]')].find(({ checked }) => !checked);
    consent?.focus({ focusVisible: true, preventScroll: true });
    consent?.scrollIntoView({ block: 'center', behavior: 'smooth' });
  });
  const box = Object.assign(document.createElement('div'), { className: 'demo-help' });
  box.append(Object.assign(document.createElement('p'), { textContent: window.demoguard.explanation }), button);
  form.prepend(box);

  // The checkout keeps the reason to itself when the shop refuses a visitor, for example after the hourly limit.
  const refusal = Object.assign(document.createElement('p'), { className: 'demo-help__refusal' });
  refusal.setAttribute('role', 'alert');
  box.append(refusal);
  window.prestashop.on('opcGuestInitFailed', ({ resp }) => {
    refusal.textContent = Object.values(resp?.errors ?? {}).flat().join(' ');
    if (refusal.textContent) box.scrollIntoView({ block: 'center', behavior: 'smooth' });
  });
})();
