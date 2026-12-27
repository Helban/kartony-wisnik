import { CanvasTexture, RepeatWrapping, SRGBColorSpace } from 'three';

const PRINT = '#7d1029';
const LETTERS = 'Rubik, sans-serif';
const PICTOGRAMS = 'M12 40V12M5 20l7-9 7 9M29 40V12M22 20l7-9 7 9M3 46h36M52 6h20c1 14-2 20-10 20S51 20 52 6ZM62 26v17M54 45h16M84 26C85 12 93 7 101 7s16 5 17 19ZM101 26v14c0 6 7 6 7 0';

const canvasTexture = (width, height, paint) => {
  const canvas = Object.assign(document.createElement('canvas'), { width, height });
  paint(canvas.getContext('2d'), width, height);
  const texture = new CanvasTexture(canvas);
  texture.colorSpace = SRGBColorSpace;
  texture.anisotropy = 8;
  return texture;
};

/** The cut edge of corrugated board: two liners with the wave between them. */
export const edgeTexture = () => {
  const texture = canvasTexture(64, 32, (pen) => {
    pen.fillStyle = '#7d5631';
    pen.fillRect(0, 0, 64, 32);
    pen.strokeStyle = '#d6ab78';
    pen.lineWidth = 5;
    pen.beginPath();
    for (let x = 0; x <= 64; x += 2) pen.lineTo(x, 16 + Math.sin((x / 64) * Math.PI * 2) * 9);
    pen.stroke();
    pen.fillStyle = '#d9b183';
    pen.fillRect(0, 0, 64, 5);
    pen.fillRect(0, 27, 64, 5);
  });
  texture.wrapS = RepeatWrapping;
  return texture;
};

/** Flexo ink on rough board: small spots stay bare. */
const wearInk = (pen, width, height) => {
  pen.save();
  pen.resetTransform();
  pen.globalCompositeOperation = 'destination-out';
  for (let spot = 0; spot < 5200; spot += 1) {
    pen.globalAlpha = 0.15 + Math.random() * 0.45;
    pen.fillRect(Math.random() * width, Math.random() * height, 1 + Math.random() * 3, 1 + Math.random() * 2.4);
  }
  pen.restore();
};

const drawLogo = (pen, logo, { x, y, width, height }) => {
  const scale = Math.min(width / logo.naturalWidth, height / logo.naturalHeight);
  const drawn = [logo.naturalWidth * scale, logo.naturalHeight * scale];
  pen.drawImage(logo, x + (width - drawn[0]) / 2, y + (height - drawn[1]) / 2, ...drawn);
};

export const logoTexture = (logo) => canvasTexture(1024, 384, (pen, width, height) => {
  drawLogo(pen, logo, { x: 16, y: 16, width: width - 32, height: height - 32 });
  wearInk(pen, width, height);
});

/** The size and the "this way up, fragile, keep dry" pictograms. */
export const marksTexture = (size) => canvasTexture(1024, 600, (pen, width, height) => {
  pen.fillStyle = PRINT;
  pen.strokeStyle = PRINT;
  pen.font = `900 136px ${LETTERS}`;
  pen.letterSpacing = '-4px';
  pen.textAlign = 'center';
  pen.fillText(size, width / 2, 140, width - 24);
  pen.translate(150, 215);
  pen.scale(6, 6);
  pen.lineWidth = 3.6;
  pen.stroke(new Path2D(PICTOGRAMS));
  wearInk(pen, width, height);
});

export const itemTexture = (name, size) => canvasTexture(1024, 640, (pen, width, height) => {
  const paper = pen.createLinearGradient(0, 0, width, height);
  paper.addColorStop(0, '#fbf8f5');
  paper.addColorStop(1, '#efe7e2');
  pen.fillStyle = paper;
  pen.fillRect(0, 0, width, height);
  pen.fillStyle = PRINT;
  pen.fillRect(width * 0.13, 0, width * 0.085, height);
  pen.fillStyle = '#fff';
  pen.shadowColor = '#3c1d0a55';
  pen.shadowBlur = 14;
  pen.shadowOffsetY = 4;
  pen.fillRect(width * 0.34, height * 0.25, width * 0.54, height * 0.48);
  pen.shadowColor = 'transparent';
  pen.fillStyle = '#2b1408';
  pen.font = `700 66px ${LETTERS}`;
  pen.fillText(name, width * 0.38, height * 0.45, width * 0.46);
  pen.fillStyle = PRINT;
  pen.font = `900 62px ${LETTERS}`;
  pen.letterSpacing = '-2px';
  pen.fillText(size, width * 0.38, height * 0.61, width * 0.46);
});

export const itemSideTexture = () => canvasTexture(1024, 256, (pen, width, height) => {
  pen.fillStyle = '#f4eeea';
  pen.fillRect(0, 0, width, height);
  pen.fillStyle = PRINT;
  pen.fillRect(width * 0.13, 0, width * 0.085, height);
});

/** Paper tape with glass threads, the logo of the shop repeated along it. */
export const tapeTexture = (logo) => {
  const texture = canvasTexture(1024, 192, (pen, width, height) => {
    pen.fillStyle = '#c39a6b';
    pen.fillRect(0, 0, width, height);
    pen.globalAlpha = 0.16;
    pen.strokeStyle = '#fff3df';
    for (let x = -height; x < width; x += 26) {
      pen.beginPath();
      pen.moveTo(x, height);
      pen.lineTo(x + height, 0);
      pen.moveTo(x, 0);
      pen.lineTo(x + height, height);
      pen.stroke();
    }
    pen.globalAlpha = 1;
    pen.fillStyle = PRINT;
    pen.fillRect(0, 12, width, 8);
    pen.fillRect(0, height - 20, width, 8);
    [0, width / 2].forEach((x) => drawLogo(pen, logo, { x: x + 40, y: 36, width: width / 2 - 80, height: height - 72 }));
  });
  texture.wrapS = RepeatWrapping;
  return texture;
};

/** Darkness that gathers in the corners of the carton, from the floor up. */
export const cornerShade = () => canvasTexture(128, 128, (pen) => {
  pen.fillStyle = '#fff';
  pen.fillRect(0, 0, 128, 128);
  [[0, 128, 0, 10, 0.72], [0, 0, 46, 0, 0.42], [128, 0, 82, 0, 0.42]].forEach(([fromX, fromY, toX, toY, depth]) => {
    const shade = pen.createLinearGradient(fromX, fromY, toX, toY);
    shade.addColorStop(0, `rgba(20,8,2,${depth})`);
    shade.addColorStop(1, 'rgba(20,8,2,0)');
    pen.fillStyle = shade;
    pen.fillRect(0, 0, 128, 128);
  });
});

/** The shadow right under the carton, where no sun gets. */
export const contactShade = () => canvasTexture(256, 256, (pen) => {
  const dark = pen.createRadialGradient(128, 128, 40, 128, 128, 128);
  dark.addColorStop(0, 'rgba(35,14,3,.75)');
  dark.addColorStop(0.62, 'rgba(35,14,3,.42)');
  dark.addColorStop(1, 'rgba(35,14,3,0)');
  pen.fillStyle = dark;
  pen.fillRect(0, 0, 256, 256);
});

/** A scored line: the board is pressed in the middle and catches light on both sides. */
export const creaseTexture = () => canvasTexture(8, 64, (pen) => {
  const pressed = pen.createLinearGradient(0, 0, 0, 64);
  [[0, 'rgba(255,236,208,0)'], [0.24, 'rgba(255,236,208,.34)'], [0.42, 'rgba(74,41,15,.5)'], [0.58, 'rgba(74,41,15,.5)'], [0.76, 'rgba(255,236,208,.28)'], [1, 'rgba(255,236,208,0)']]
    .forEach(([at, colour]) => pressed.addColorStop(at, colour));
  pen.fillStyle = pressed;
  pen.fillRect(0, 0, 8, 64);
});

/** Where the board is glued into a ring: the end of the sheet shows on the narrow side. */
export const seamTexture = () => canvasTexture(64, 8, (pen) => {
  const step = pen.createLinearGradient(0, 0, 64, 0);
  [[0, 'rgba(60,32,10,0)'], [0.68, 'rgba(60,32,10,.1)'], [0.8, 'rgba(52,27,8,.62)'], [0.86, 'rgba(255,238,212,.4)'], [1, 'rgba(255,238,212,0)']]
    .forEach(([at, colour]) => step.addColorStop(at, colour));
  pen.fillStyle = step;
  pen.fillRect(0, 0, 64, 8);
});
