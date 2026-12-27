const filter = document.querySelector('.js-locker-filter');
const rows = [...document.querySelectorAll('.js-carton-row')];

const showUpTo = (size) => {
  rows.forEach((row) => {
    const { locker } = row.dataset;
    row.hidden = size !== '' && (locker === '' || locker > size);
  });
};

if (filter) {
  filter.hidden = false;
  filter.addEventListener('click', (event) => {
    const chosen = event.target.closest('button');
    if (!chosen) return;
    filter.querySelectorAll('button').forEach((button) => button.setAttribute('aria-pressed', String(button === chosen)));
    showUpTo(chosen.dataset.locker);
  });
}
