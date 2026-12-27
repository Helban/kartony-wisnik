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
  });
  form.prepend(button);
})();
