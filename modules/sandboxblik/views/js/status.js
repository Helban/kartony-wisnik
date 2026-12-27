const PAUSE_MS = 3000;
const MOST_QUESTIONS = 40;

const box = document.querySelector('.js-blik-status');
const pause = () => new Promise((resolve) => { setTimeout(resolve, PAUSE_MS); });

const show = (state) => {
  box.dataset.state = state;
  box.querySelectorAll('[data-for]').forEach((sentence) => { sentence.hidden = sentence.dataset.for !== state; });
};

for (let question = 0; box.dataset.state === 'waiting' && question < MOST_QUESTIONS; question += 1) {
  await pause();
  // A lost connection is no answer: the next question may get one.
  const answer = await fetch(box.dataset.url).catch(() => null);
  const { state } = answer?.ok ? await answer.json() : {};
  if (state) show(state);
}
if (box.dataset.state === 'waiting') show('late');
