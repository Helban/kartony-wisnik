import {
  BoxGeometry, Group, MathUtils, Mesh, MeshBasicMaterial, MeshStandardMaterial, MirroredRepeatWrapping, PlaneGeometry, SRGBColorSpace,
} from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { PackingPaper } from './packing-paper.js';
import {
  contactShade, cornerShade, creaseTexture, edgeTexture, itemSideTexture, itemTexture, logoTexture, marksTexture, seamTexture, tapeTexture,
} from './textures.js';

const BOARD_CM = 0.55;
const WAVE_CM = 0.8;
const PHOTO_CM = 26;
const TAPE_CM = 5;
const TAPE_DOWN_CM = 5.5;
const TAPE_REPEAT_CM = TAPE_CM * 5.33;
const CREASE_CM = 1.1;
const SEAM_CM = 2.2;
const RIGHT_ANGLE = Math.PI / 2;
/** No two flaps of a real carton stand at the same angle. */
const FLAP_LEAN = [0.05, -0.12, -0.04, 0.1];

const decal = (map) => new Mesh(
  new PlaneGeometry(1, 1),
  new MeshStandardMaterial({ map, transparent: true, roughness: 1, polygonOffset: true, polygonOffsetFactor: -2 }),
);

/**
 * A slotted carton in centimetres, standing on y = 0. pose() takes its size { l, w, h }, the size of the item
 * { il, iw, ih } and three shares from 0 to 1: open, tape, fill.
 */
export class CartonModel {
  constructor({ board, paper, logo, item }) {
    this.itemName = item;
    this.logo = logo;
    this.group = new Group();
    this.board = Object.assign(board, {
      wrapS: MirroredRepeatWrapping, wrapT: MirroredRepeatWrapping, colorSpace: SRGBColorSpace, anisotropy: 8,
    });
    this.shade = cornerShade();
    this.edge = edgeTexture();
    this.crease = creaseTexture();
    this.addWalls();
    this.addPrint();
    this.addItem();
    this.addTape();
    this.paper = new PackingPaper(paper);
    this.contact = new Mesh(
      new PlaneGeometry(1, 1),
      new MeshBasicMaterial({ map: contactShade(), transparent: true, depthWrite: false }),
    );
    this.contact.rotation.x = -RIGHT_ANGLE;
    this.contact.position.y = 0.02;
    this.group.add(this.contact, this.paper.mesh);
  }

  addWalls() {
    this.walls = [0, 1, 2, 3].map((quarter) => {
      const angle = quarter * RIGHT_ANGLE;
      const side = new Group();
      side.rotation.y = angle;
      const wall = this.panel();
      const flap = this.panel();
      flap.userData.inner.aoMap = null;
      const creases = [1, -1].map((facing) => {
        const crease = decal(this.crease);
        crease.position.z = facing * (BOARD_CM / 2 + 0.02);
        crease.rotation.y = facing > 0 ? 0 : Math.PI;
        return crease;
      });
      const hinge = new Group();
      hinge.add(flap, ...creases);
      side.add(wall, hinge);
      this.group.add(side);
      return { side, wall, hinge, flap, creases, angle, isLong: quarter % 2 === 0, lean: FLAP_LEAN[quarter] };
    });
    this.floor = this.panel();
    this.floor.rotation.x = -RIGHT_ANGLE;
    this.floorGap = decal(this.crease);
    this.floorGap.rotation.x = -RIGHT_ANGLE;
    this.group.add(this.floor, this.floorGap);
  }

  /** One sheet of board: photographed liner on both faces, the wave on the cut edges. */
  panel() {
    const liner = (colour, aoMap) => {
      const map = this.board.clone();
      return new MeshStandardMaterial({ map, bumpMap: map, bumpScale: 1.4, roughness: 0.95, color: colour, aoMap });
    };
    const cut = () => new MeshStandardMaterial({ map: this.edge.clone(), roughness: 1 });
    const face = liner('#ffffff', null);
    const inner = liner('#efe3d6', this.shade);
    const across = cut();
    const up = cut();
    up.map.center.set(0.5, 0.5);
    up.map.rotation = RIGHT_ANGLE;
    const mesh = new Mesh(new BoxGeometry(1, 1, 1), [up, up, across, across, face, inner]);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    mesh.userData = { face, inner, across };
    return mesh;
  }

  addPrint() {
    this.logoPrint = decal(logoTexture(this.logo));
    this.marks = decal(null);
    this.seam = decal(seamTexture());
    this.walls[0].side.add(this.logoPrint);
    this.walls[1].side.add(this.marks, this.seam);
  }

  addItem() {
    const plain = new MeshStandardMaterial({ color: '#f4eeea', roughness: 0.6 });
    const banded = new MeshStandardMaterial({ map: itemSideTexture(), roughness: 0.6 });
    this.itemLid = new MeshStandardMaterial({ roughness: 0.6 });
    this.item = new Mesh(new RoundedBoxGeometry(1, 1, 1, 3, 0.018), [plain, plain, this.itemLid, plain, banded, banded]);
    this.item.castShadow = true;
    this.item.receiveShadow = true;
    this.group.add(this.item);
  }

  addTape() {
    const map = tapeTexture(this.logo);
    const strip = () => {
      const mesh = new Mesh(new PlaneGeometry(1, 1), new MeshStandardMaterial({ map: map.clone(), roughness: 0.62 }));
      mesh.receiveShadow = true;
      return mesh;
    };
    this.tape = strip();
    this.tape.rotation.x = -RIGHT_ANGLE;
    this.tapeEnds = [-1, 1].map((end) => {
      const mesh = strip();
      mesh.rotation.set(0, end * RIGHT_ANGLE, -end * RIGHT_ANGLE, 'YXZ');
      return { mesh, end };
    });
    this.group.add(this.tape, ...this.tapeEnds.map(({ mesh }) => mesh));
  }

  /** The labels are painted once per size, not on every frame. */
  label(cartonSize, itemSize) {
    this.marks.material.map?.dispose();
    this.marks.material.map = marksTexture(cartonSize);
    this.marks.material.needsUpdate = true;
    this.itemLid.map?.dispose();
    this.itemLid.map = itemTexture(this.itemName, itemSize);
    this.itemLid.needsUpdate = true;
  }

  pose(state) {
    this.walls.forEach((part) => this.placeWall(part, state));
    this.sizePanel(this.floor, state.l, state.w);
    this.floor.position.y = BOARD_CM / 2;
    this.floorGap.scale.set(state.l - BOARD_CM, CREASE_CM * 0.8, 1);
    this.floorGap.position.y = BOARD_CM + 0.02;
    this.placePrint(state);
    this.item.scale.set(state.il, state.ih, state.iw);
    this.item.position.y = state.ih / 2 + BOARD_CM;
    this.contact.scale.set(state.l * 1.32, state.w * 1.42, 1);
    this.paper.press(state, BOARD_CM);
    this.placeTape(state);
  }

  placeWall(part, state) {
    const { isLong, angle } = part;
    const across = isLong ? state.l : state.w;
    const away = (isLong ? state.w : state.l) / 2;
    part.side.position.set(Math.sin(angle) * away, 0, Math.cos(angle) * away);
    const top = state.h + (isLong ? BOARD_CM : 0);
    this.sizePanel(part.wall, across + (isLong ? BOARD_CM : -BOARD_CM), top);
    part.wall.position.y = top / 2;

    const flapWidth = across + (isLong ? BOARD_CM : -BOARD_CM * 1.2);
    const flapLength = state.w / 2 + BOARD_CM / 2 - 0.08;
    this.sizePanel(part.flap, flapWidth, flapLength);
    part.flap.position.y = flapLength / 2;
    part.creases.forEach((crease) => {
      crease.scale.set(flapWidth, CREASE_CM, 1);
      crease.position.y = CREASE_CM / 2 - 0.1;
    });
    const settled = (BOARD_CM / 2) * (1 - state.open);
    part.hinge.position.set(0, top + settled, settled);
    part.hinge.rotation.x = this.flapAngle(part, state);
  }

  sizePanel(mesh, width, height) {
    mesh.scale.set(width, height, BOARD_CM);
    const { face, inner, across } = mesh.userData;
    [face, inner].forEach(({ map }) => map.repeat.set(width / PHOTO_CM, height / PHOTO_CM));
    across.map.repeat.set(width / WAVE_CM, 1);
  }

  /** Flaps that face the viewer lie flatter, so that they do not hide what is inside. */
  flapAngle({ angle, isLong, lean }, { turn, open }) {
    const facing = Math.max(0, Math.cos(turn + angle));
    // Short flaps go in first and come out last.
    const closed = isLong ? MathUtils.smoothstep(1 - open, 0.34, 1) : MathUtils.smoothstep(1 - open, 0, 0.72);
    return MathUtils.lerp(0.56 + facing * 0.92 + lean, -RIGHT_ANGLE, closed);
  }

  placePrint({ l, w, h }) {
    const front = BOARD_CM / 2 + 0.03;
    this.logoPrint.scale.set(l * 0.42, l * 0.42 * 0.375, 1);
    this.logoPrint.position.set(-l * 0.24, l * 0.079 + h * 0.1, front);
    const mark = Math.min(w * 0.74, h * 0.92);
    this.marks.scale.set(mark, mark * 0.586, 1);
    this.marks.position.set(0, mark * 0.293 + h * 0.08, front);
    this.seam.scale.set(SEAM_CM, h, 1);
    this.seam.position.set(-w / 2 + SEAM_CM * 0.72, h / 2, front - 0.01);
  }

  placeTape({ l, h, tape }) {
    const run = l + BOARD_CM * 2;
    const top = h + BOARD_CM * 2 + 0.05;
    this.tape.visible = tape > 0.01;
    this.tape.scale.set(Math.max(0.01, run * tape), TAPE_CM, 1);
    this.tape.position.set(-(run / 2) * (1 - tape), top, 0);
    this.tape.material.map.repeat.set((run * tape) / TAPE_REPEAT_CM, 1);
    this.tapeEnds.forEach(({ mesh, end }) => {
      const share = end < 0 ? Math.min(1, tape * 6) : MathUtils.smoothstep(tape, 0.93, 1);
      const down = TAPE_DOWN_CM * share;
      mesh.visible = down > 0.05;
      mesh.scale.set(Math.max(0.01, down), TAPE_CM, 1);
      mesh.position.set(end * (l / 2 + BOARD_CM + 0.04), top - down / 2, 0);
      mesh.material.map.repeat.set(down / TAPE_REPEAT_CM, 1);
    });
  }
}
