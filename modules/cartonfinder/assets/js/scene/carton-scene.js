import {
  DirectionalLight, HemisphereLight, MathUtils, Mesh, NeutralToneMapping, PCFShadowMap, PerspectiveCamera, PlaneGeometry, Scene, ShadowMaterial, TextureLoader, WebGLRenderer,
} from 'three';
import { CartonModel } from './carton-model.js';

const FIELD_OF_VIEW = 24;
const DISTANCE = 16;
const VIEW_TILT = 0.56;
const EASE_PER_SECOND = 7;
const LID_EASE_PER_SECOND = 2.9;
const AT_REST = 0.0008;
const SUN_SPREAD = 1.5;
/** Points laid this far apart around a circle never line up into rows. */
const GOLDEN_ANGLE = Math.PI * (3 - Math.sqrt(5));
const START = { l: 30, w: 20, h: 15, il: 27, iw: 17, ih: 12, turn: -0.6, open: 1, tape: 0, fill: 0 };

const loadImage = async (address) => {
  const image = Object.assign(new Image(), { src: address });
  await image.decode();
  return image;
};

export const loadCartonScene = async (host, { board, paper, logo, item }) => {
  const loader = new TextureLoader();
  const [boardPhoto, paperPhoto, logoImage] = await Promise.all([
    loader.loadAsync(board),
    loader.loadAsync(paper),
    loadImage(logo),
    // The labels are painted on a canvas, which does not wait for a font.
    document.fonts.load('900 40px Rubik', '30 × 20'),
    document.fonts.load('700 40px Rubik', item),
  ]);
  return new CartonScene(host, new CartonModel({ board: boardPhoto, paper: paperPhoto, logo: logoImage, item }));
};

/** Draws only while something moves. The host carries data-scene="moving" or "resting". */
class CartonScene {
  constructor(host, model) {
    this.host = host;
    this.model = model;
    this.now = { ...START };
    this.goal = { ...START };
    this.renderer = new WebGLRenderer({ alpha: true, antialias: true });
    this.renderer.toneMapping = NeutralToneMapping;
    this.renderer.shadowMap.enabled = true;
    this.renderer.shadowMap.type = PCFShadowMap;
    this.renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    this.scene = new Scene();
    this.camera = new PerspectiveCamera(FIELD_OF_VIEW, 1, 1, 100);
    this.addLight();
    this.scene.add(model.group);
    host.append(this.renderer.domElement);
    new ResizeObserver(() => this.resize()).observe(host);
    this.resize();
  }

  /** One sun split into several, a little apart: the farther a shadow falls, the softer its edge. */
  addLight() {
    const suns = matchMedia('(pointer: coarse)').matches ? 6 : 11;
    this.scene.add(new HemisphereLight('#ffffff', '#e6cba8', 1.95));
    for (let index = 0; index < suns; index += 1) {
      const around = index * GOLDEN_ANGLE;
      const spread = SUN_SPREAD * Math.sqrt(index / (suns - 1));
      const sun = new DirectionalLight('#fff9f0', 2.1 / suns);
      sun.position.set(-5.5 + Math.cos(around) * spread, 11, 6.5 + Math.sin(around) * spread);
      sun.castShadow = true;
      sun.shadow.mapSize.set(1024, 1024);
      sun.shadow.radius = 5;
      sun.shadow.bias = -0.0008;
      sun.shadow.normalBias = 0.025;
      Object.assign(sun.shadow.camera, { left: -6, right: 6, top: 6, bottom: -6, near: 1, far: 30 });
      this.scene.add(sun);
    }
    const ground = new Mesh(new PlaneGeometry(40, 40), new ShadowMaterial({ color: '#3a1c08', opacity: 0.5 }));
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    this.scene.add(ground);
  }

  resize() {
    const { clientWidth: width, clientHeight: height } = this.host;
    if (!width || !height) return;
    this.renderer.setSize(width, height);
    const tall = 2 * Math.tan(MathUtils.degToRad(FIELD_OF_VIEW / 2)) * DISTANCE;
    this.frame = { width: tall * (width / height), height: tall };
    this.camera.aspect = width / height;
    this.camera.position.set(0, Math.sin(VIEW_TILT) * DISTANCE, Math.cos(VIEW_TILT) * DISTANCE);
    this.camera.lookAt(0, tall * 0.145, 0);
    this.camera.updateProjectionMatrix();
    this.draw();
  }

  label(cartonSize, itemSize) {
    this.model.label(cartonSize, itemSize);
  }

  moveTo(goal) {
    Object.assign(this.goal, goal);
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) this.jumpTo(goal);
    this.draw();
  }

  jumpTo(goal) {
    Object.assign(this.goal, goal);
    Object.assign(this.now, this.goal, { tape: this.goal.open === 0 ? 1 : 0 });
    this.draw();
  }

  draw() {
    this.host.dataset.scene = 'moving';
    this.waiting ??= requestAnimationFrame((time) => this.drawFrame(time));
  }

  drawFrame(time) {
    this.waiting = null;
    const seconds = Math.min(0.05, (time - (this.last ?? time - 16)) / 1000);
    const moving = this.step(seconds);
    this.model.pose(this.now);
    this.model.group.rotation.y = this.now.turn;
    this.model.group.scale.setScalar(this.scaleToFit(this.now));
    this.renderer.render(this.scene, this.camera);
    this.last = moving ? time : undefined;
    if (moving) this.draw();
    else this.host.dataset.scene = 'resting';
  }

  /** Moves everything a step closer to the goal and says whether anything is still on its way. */
  step(seconds) {
    // The tape goes on once the flaps are down and comes off before they lift.
    const closing = this.goal.open === 0;
    const taped = this.now.tape > 0.15;
    const goal = {
      ...this.goal,
      tape: closing && this.now.open < 0.06 ? 1 : 0,
      open: !closing && taped ? this.now.open : this.goal.open,
    };
    let moving = goal.open !== this.goal.open;
    Object.entries(goal).forEach(([key, target]) => {
      const left = target - this.now[key];
      if (Math.abs(left) <= AT_REST * Math.max(1, Math.abs(target))) {
        this.now[key] = target;
        return;
      }
      const ease = key === 'open' ? LID_EASE_PER_SECOND : EASE_PER_SECOND;
      this.now[key] += left * (1 - Math.exp(-ease * seconds));
      moving = true;
    });
    return moving || (closing && this.now.tape !== 1);
  }

  /** Every carton fills the frame, a bigger one a little more. */
  scaleToFit({ l, w, h }) {
    const span = l * 0.83 + w * 1.05;
    const tall = h * 0.86 + (l + w) * 0.27 + w * 0.42;
    const fit = Math.min((this.frame.width * 0.7) / span, (this.frame.height * 0.69) / tall);
    return fit * (0.93 + Math.min(l, 80) / 1100);
  }
}
