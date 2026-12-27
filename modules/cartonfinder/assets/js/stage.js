import { standingIn } from './packing.js';

const QUARTER_TURN = Math.PI / 2;
const START_TURN = -0.6;
const TURN_PER_PIXEL = 0.008;
const SIGNS_OF_LIFE = ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'scroll'];

const hasWebGl = () => Boolean(document.createElement('canvas').getContext('webgl2'));

/**
 * The carton on the first screen. A picture stands in for it until the visitor does anything, because the 3D code is
 * larger than the rest of the page. Without WebGL the picture stays and changes with the chosen carton.
 */
export class Stage {
  constructor(host, assets) {
    this.host = host;
    this.assets = assets;
    this.picture = host.querySelector('.js-stage-picture');
    this.lid = host.querySelector('.js-stage-lid');
    this.turnButton = host.querySelector('.js-stage-turn');
    this.state = { open: 1, turn: START_TURN, fill: 0 };
    if (!hasWebGl()) {
      this.isFlat = true;
      return;
    }
    host.querySelector('.js-stage-handles').hidden = false;
    this.lid.addEventListener('click', () => this.toggleLid());
    this.turnButton.addEventListener('click', () => this.move({ turn: this.state.turn + QUARTER_TURN }));
    host.addEventListener('pointerdown', (event) => this.followPointer(event));
    this.waitForVisitor();
  }

  /** @param {{carton: string, item: string}} prints sizes to print on the carton and on the item */
  show(carton, item, prints) {
    this.shown = { carton, item, prints };
    if (this.isFlat) this.showPhoto(carton);
    else this.draw();
  }

  fill(share) {
    this.move({ fill: share });
  }

  move(change) {
    Object.assign(this.state, change);
    this.scene?.moveTo(change);
  }

  toggleLid() {
    this.move({ open: 1 - this.state.open });
    this.lid.textContent = this.state.open ? this.lid.dataset.close : this.lid.dataset.open;
    this.lid.setAttribute('aria-pressed', String(!this.state.open));
  }

  waitForVisitor() {
    const start = () => {
      SIGNS_OF_LIFE.forEach((sign) => window.removeEventListener(sign, start));
      this.load();
    };
    SIGNS_OF_LIFE.forEach((sign) => window.addEventListener(sign, start, { passive: true }));
  }

  async load() {
    try {
      const { loadCartonScene } = await import('./scene/carton-scene.js');
      this.scene = await loadCartonScene(this.host.querySelector('.js-stage-canvas'), this.assets);
    } catch {
      // A blocked file or a driver that gives up: the shop has to work without the carton, so its photo takes over.
      this.isFlat = true;
      this.host.querySelector('.js-stage-handles').hidden = true;
      if (this.shown) this.showPhoto(this.shown.carton);
      return;
    }
    this.draw('jumpTo');
    this.host.classList.add('is-live');
  }

  /** @param {'moveTo'|'jumpTo'} manner a new carton moves into place, the very first one is there at once */
  draw(manner = 'moveTo') {
    if (!this.scene || !this.shown) return;
    const { carton: { inside }, item, prints } = this.shown;
    const [il, iw, ih] = standingIn(item, inside);
    const [l, w, h] = inside;
    this.scene.label(prints.carton, prints.item);
    this.scene[manner]({ ...this.state, l, w, h, il, iw, ih });
  }

  showPhoto(carton) {
    const isUntouched = !this.picture.classList.contains('is-photo');
    if (!carton.photo || (carton.isOnPicture && isUntouched)) return;
    this.picture.querySelectorAll('source').forEach((source) => source.remove());
    this.picture.querySelector('img').src = carton.photo;
    this.picture.classList.add('is-photo');
  }

  followPointer(start) {
    if (start.target.closest('button')) return;
    this.host.setPointerCapture(start.pointerId);
    const from = this.state.turn;
    const follow = (event) => this.move({ turn: from + (event.clientX - start.clientX) * TURN_PER_PIXEL });
    const stop = () => {
      this.host.removeEventListener('pointermove', follow);
      ['pointerup', 'pointercancel'].forEach((end) => this.host.removeEventListener(end, stop));
    };
    this.host.addEventListener('pointermove', follow);
    ['pointerup', 'pointercancel'].forEach((end) => this.host.addEventListener(end, stop));
  }
}
