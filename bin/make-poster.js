/**
 * Takes the pictures that stand in for the 3D carton. Run it after a change of the scene, with the shop running:
 *     node bin/make-poster.js       Kartony Wiśnik, whose pictures come with the module
 *     node bin/make-poster.js en    Cherrybarrow Boxes, put in place by content/seed.php
 */
import { writeFile } from 'node:fs/promises';
import { chromium } from '@playwright/test';

const SHOPS = {
  pl: { url: 'http://localhost:8880', pictures: 'modules/cartonfinder/views/img' },
  en: { url: 'http://localhost:8890', pictures: 'content/en/brand' },
};
const { url: SHOP, pictures: PICTURES } = SHOPS[process.argv[2] ?? 'pl'];
const SHOTS = [
  { file: 'poster.webp', viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1.5 },
  { file: 'poster-phone.webp', viewport: { width: 390, height: 844 }, deviceScaleFactor: 2 },
];
const ONLY_THE_CARTON = `
  html, body, main, .carton-finder { background: none !important; }
  body *:not(:has(canvas)):not(canvas) { visibility: hidden !important; }
`;

const browser = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'] });
await Promise.all(SHOTS.map(async ({ file, ...screen }) => {
  const page = await browser.newPage({ ...screen, reducedMotion: 'reduce' });
  await page.goto(SHOP);
  await page.mouse.move(200, 200);
  const stage = page.locator('.js-stage-canvas');
  await page.locator('.js-stage-canvas[data-scene="resting"]').waitFor({ timeout: 60_000 });
  await page.addStyleTag({ content: ONLY_THE_CARTON });
  await stage.evaluate((element) => element.scrollIntoView({ block: 'center' }));
  const shot = await page.screenshot({ clip: await stage.boundingBox(), omitBackground: true });
  const webp = await page.evaluate(async (png) => {
    const picture = await createImageBitmap(await (await fetch(`data:image/png;base64,${png}`)).blob());
    const canvas = Object.assign(document.createElement('canvas'), { width: picture.width, height: picture.height });
    canvas.getContext('2d').drawImage(picture, 0, 0);
    return canvas.toDataURL('image/webp', 0.72).split(',')[1];
  }, shot.toString('base64'));
  await writeFile(`${PICTURES}/${file}`, Buffer.from(webp, 'base64'));
}));
await browser.close();
