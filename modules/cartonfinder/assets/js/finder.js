import { addToCart } from './cart.js';
import {
  cartonsFor, emptyLitres, fillerBags, lineTotal, nextStep, parseSide, priceAt, slack, tapeRolls,
} from './packing.js';
import { Stage } from './stage.js';

const COUNTS = [1, 5, 10, 25, 50, 100, 200, 300, 500];
const SHOWN_CARTONS = 4;

class Finder {
  constructor(root) {
    const setup = JSON.parse(root.querySelector('.js-finder-setup').textContent);
    Object.assign(this, setup);
    this.money = new Intl.NumberFormat(setup.locale, { style: 'currency', currency: setup.currency });
    this.plural = new Intl.PluralRules(setup.locale);
    this.decimal = new Intl.NumberFormat(setup.locale, { maximumFractionDigits: 1 });
    this.root = root;
    this.sides = [...root.querySelectorAll('.js-finder-side')];
    this.slip = this.find('slip');
    this.count = Number(this.find('count').value);
    this.stage = new Stage(this.find('stage'), setup.scene);
    this.listen();
    this.look();
  }

  find(name) {
    return this.root.querySelector(`.js-finder-${name}`);
  }

  say(text, values = {}) {
    return Object.entries(values).reduce((said, [name, value]) => said.replaceAll(`%${name}%`, value), this.texts[text]);
  }

  listen() {
    this.sides.forEach((side) => {
      side.addEventListener('input', () => this.look());
      side.addEventListener('change', () => this.look({ isFinished: true }));
    });
    this.find('others').addEventListener('click', (event) => {
      const chosen = event.target.closest('button');
      if (chosen) this.choose(this.cartons.find(({ id }) => id === Number(chosen.value)));
    });
    this.find('steps').addEventListener('input', (event) => this.setCount(COUNTS[event.target.value]));
    this.find('count').addEventListener('input', (event) => {
      const count = parseInt(event.target.value, 10);
      if (count > 0) this.setCount(count);
    });
    // An emptied field goes back to the number the prices are for.
    this.find('count').addEventListener('change', (event) => { event.target.value = this.count; });
    this.root.querySelectorAll('.js-finder-extra').forEach((extra) => extra.addEventListener('change', () => this.reckon()));
    this.slip.addEventListener('submit', (event) => {
      event.preventDefault();
      this.order();
    });
  }

  setCount(count) {
    this.count = count;
    const field = this.find('count');
    if (Number(field.value) !== count) field.value = count;
    this.find('steps').value = COUNTS.findLastIndex((step) => step <= count);
    this.reckon();
  }

  /** Reads the three sides. An emptied field says nothing yet: the next digit is on its way. */
  look({ isFinished = false } = {}) {
    const item = this.sides.map((side) => parseSide(side.value));
    const isWrong = ({ value }, index) => Number.isNaN(item[index]) && (isFinished || value !== '');
    this.sides.forEach((side, index) => {
      if (isWrong(side, index)) side.setAttribute('aria-invalid', 'true');
      else side.removeAttribute('aria-invalid');
    });
    if (this.sides.some(isWrong)) this.sayNoCarton(this.say('unreadable'));
    if (item.some(Number.isNaN)) return;

    this.item = item;
    this.fitting = cartonsFor(item, this.cartons);
    if (this.fitting.length) this.choose(this.fitting[0]);
    else this.sayNoCarton(this.say('nothing_fits', { size: this.cartons.at(-1).size.replaceAll(' ', '\u00a0') }), { canAsk: true });
  }

  /** The slip must not offer the carton found before. */
  sayNoCarton(reason, { canAsk = false } = {}) {
    this.carton = null;
    this.find('fit').textContent = reason;
    this.find('others').replaceChildren();
    ['name', 'locker', 'tier', 'total'].forEach((name) => { this.find(name).textContent = ''; });
    this.slip.classList.add('is-empty');
    this.find('ask').hidden = !canAsk;
    this.find('add').hidden = true;
  }

  choose(carton) {
    this.carton = carton;
    this.slip.classList.remove('is-empty');
    this.find('ask').hidden = true;
    this.find('add').hidden = false;
    const name = Object.assign(document.createElement('b'), { textContent: carton.size });
    const [before, after] = this.say('fits', {
      slack: slack(this.item, carton.inside).map((side) => this.decimal.format(side)).join('\u00a0×\u00a0'),
    }).split('%size%');
    this.find('fit').replaceChildren(before, name, after);
    this.find('others').replaceChildren(...this.fitting.slice(0, SHOWN_CARTONS).map((other) => {
      const button = Object.assign(document.createElement('button'), {
        type: 'button', value: other.id, textContent: other.size.replace(' cm', ''),
      });
      button.setAttribute('aria-pressed', String(other === carton));
      return button;
    }));
    const link = this.find('name');
    link.textContent = carton.size;
    link.href = carton.url;
    this.find('locker').textContent = this.say(carton.locker ? 'locker' : 'courier', { size: carton.outside, locker: carton.locker });
    this.stage.show(carton, this.item);
    this.reckon();
  }

  /** Products of the order with their quantities, the carton first. */
  lines() {
    const { carton, count, item } = this;
    const extras = {
      tape: this.tape && tapeRolls(count, carton.inside, this.tape.holds),
      filler: this.filler && fillerBags(count, item, carton.inside, this.filler.holds),
    };
    return [
      { product: carton, quantity: count, isWanted: true },
      ...Object.entries(extras).filter(([, quantity]) => quantity).map(([kind, quantity]) => (
        { kind, product: this[kind], quantity, isWanted: this.find(kind).checked }
      )),
    ];
  }

  reckon() {
    if (!this.carton) return;
    const lines = this.lines();
    const { ladder } = this.carton;
    const next = nextStep(ladder, this.count);
    this.find('tier').textContent = [
      this.say('each', { price: this.money.format(priceAt(ladder, this.count)) }),
      next ? this.say('next', { quantity: next.from, price: this.money.format(next.price) }) : this.say('lowest'),
    ].join(' ');
    lines.filter(({ kind }) => kind).forEach(({ kind, product, quantity }) => {
      this.find(`${kind}-text`).textContent = this.say(`${kind}_${this.plural.select(quantity)}`, {
        number: quantity,
        litres: this.decimal.format(emptyLitres(this.item, this.carton.inside)),
      });
      this.find(`${kind}-price`).textContent = this.money.format(lineTotal(product.ladder, quantity));
    });
    const total = lines.filter(({ isWanted }) => isWanted)
      .reduce((sum, { product, quantity }) => sum + lineTotal(product.ladder, quantity), 0);
    this.find('total').textContent = this.money.format(total);
    this.stage.fill(this.find('filler')?.checked ? 1 : 0);
  }

  async order() {
    if (!this.carton) return;
    const button = this.find('add');
    const trouble = this.find('trouble');
    trouble.textContent = '';
    button.disabled = true;
    try {
      const wanted = this.lines().filter(({ isWanted }) => isWanted);
      const refusals = await addToCart(this.cart, wanted.map(({ product, quantity }) => ({ id: product.id, quantity })));
      trouble.textContent = refusals.join(' ');
    } catch {
      trouble.textContent = this.say('trouble');
    } finally {
      button.disabled = false;
    }
  }
}

const root = document.querySelector('.js-finder');
if (root) new Finder(root);
