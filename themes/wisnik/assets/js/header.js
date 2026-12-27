'use strict';

/* On a phone the search leaves with the page, the logo, the cart and the menu stay. */
(() => {
  const header = document.querySelector('.header');
  const update = () => header.classList.toggle('is-compact', window.scrollY > header.offsetHeight);
  window.addEventListener('scroll', update, { passive: true });
  update();
})();
