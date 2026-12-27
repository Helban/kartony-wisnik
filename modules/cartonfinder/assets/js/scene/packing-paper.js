import { Mesh, MeshStandardMaterial, MirroredRepeatWrapping, PlaneGeometry, SRGBColorSpace } from 'three';

const COLUMNS = 110;
const ROWS = 74;
const FOLD_CM = 0.62;
const UNDER_ITEM_CM = 0.35;

/** A crumpled sheet pressed in between the item and the walls. */
export class PackingPaper {
  constructor(photo) {
    Object.assign(photo, { wrapS: MirroredRepeatWrapping, wrapT: MirroredRepeatWrapping, colorSpace: SRGBColorSpace, anisotropy: 8 });
    photo.repeat.set(1.5, 1);
    this.mesh = new Mesh(new PlaneGeometry(1, 1, COLUMNS, ROWS), new MeshStandardMaterial({ map: photo, roughness: 1 }));
    this.mesh.rotation.x = -Math.PI / 2;
    this.mesh.castShadow = true;
    this.mesh.receiveShadow = true;
  }

  /** The sheet rises around the item and dips under it. */
  press({ l, w, h, il, iw, ih, fill }, board) {
    this.mesh.visible = fill > 0.02;
    if (!this.mesh.visible) return;

    this.mesh.position.y = board;
    const { position, uv } = this.mesh.geometry.attributes;
    const rim = Math.min(ih + 0.9, h - 1.1) * fill;
    for (let point = 0; point < position.count; point += 1) {
      const x = (uv.getX(point) - 0.5) * (l - board);
      const y = (uv.getY(point) - 0.5) * (w - board);
      const folds = Math.abs(Math.sin(x * 0.8 + Math.sin(y * 1.1) * 1.4)) + Math.abs(Math.sin(y * 1.05 + Math.sin(x * 0.7) * 1.7));
      const height = rim + (folds - 1) * FOLD_CM + Math.sin(x * 1.9 + y * 1.4) * 0.1;
      const beyondItem = Math.max(Math.abs(x) - il / 2, Math.abs(y) - iw / 2);
      position.setXYZ(point, x, y, beyondItem > -UNDER_ITEM_CM ? height : Math.min(height, ih - 0.8));
    }
    position.needsUpdate = true;
    this.mesh.geometry.computeVertexNormals();
  }
}
