import { expect, test } from '@playwright/test';

const zlotys = (text) => Number(text.replace(/[^\d,]/g, '').replace(',', '.'));
const measure = async (page, sides) => {
  for (const [index, side] of sides.entries()) await page.locator('.js-finder-side').nth(index).fill(side);
};

test('the tightest carton for the item, with its locker and price', async ({ page }) => {
  await page.goto('/');
  await expect(page.locator('.js-finder-fit')).toHaveText(/Pasuje 30 × 20 × 15 cm, zostaje 3\s×\s3\s×\s3\scm luzu/);
  await measure(page, ['32', '22', '4,5']);
  await expect(page.locator('.js-finder-fit')).toContainText('35 × 25 × 6 cm');
  await expect(page.locator('.js-finder-locker')).toContainText('A, mała');
  await measure(page, ['14', '9', '7']);
  await expect(page.locator('.js-finder-locker')).toHaveText('Z zewnątrz 16 × 11 × 9 cm. Skrytka paczkomatu: B, średnia.');
});

test.describe('on a phone with the bars of its browser on', () => {
  test.use({ viewport: { width: 390, height: 664 } });

  test('the carton is on the first screen', { tag: '@once' }, async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('.js-finder-fit')).toContainText('30 × 20 × 15 cm');
    const top = await page.locator('.js-stage-picture').evaluate((picture) => picture.getBoundingClientRect().top);
    expect(top).toBeLessThan(420);
  });
});

test('an item too big gets an answer and nothing to order', async ({ page }) => {
  await page.goto('/');
  await measure(page, ['120', '40', '40']);
  await expect(page.locator('.js-finder-fit')).toContainText('80 × 40 × 30 cm');
  await expect(page.locator('.js-finder-add')).toBeHidden();
  await expect(page.locator('.js-finder-ask')).toHaveAttribute('href', /kontakt/);
});

test('a side that is not a number takes the carton found before off the slip', async ({ page }) => {
  await page.goto('/');
  await measure(page, ['abc', '17', '12']);
  await expect(page.locator('.js-finder-fit')).toContainText('Wpisz każdy bok w centymetrach');
  await expect(page.locator('.js-finder-add')).toBeHidden();
  await expect(page.locator('.js-finder-total')).toBeEmpty();
  await measure(page, ['27', '17', '12']);
  await expect(page.locator('.js-finder-add')).toBeVisible();
  await expect(page.locator('.js-finder-total')).toContainText('47,25');
});

test('tape and filling are left for the customer to choose, then go to the cart with the cartons', async ({ page }) => {
  await page.goto('/');
  const extras = page.locator('.js-finder-extra');
  await expect(extras).toHaveCount(2);
  for (const extra of await extras.all()) await expect(extra).not.toBeChecked();
  await expect(page.locator('.js-finder-total')).toHaveText(/47,25/);

  await page.locator('.js-finder-count').fill('100');
  await page.locator('.js-finder-tape').check();
  await page.locator('.js-finder-filler').check();
  await expect(page.locator('.js-finder-tape-text')).toContainText('2 rolki');
  await expect(page.locator('.js-finder-filler-text')).toContainText('4 worki');
  const promised = zlotys(await page.locator('.js-finder-total').innerText());
  expect(promised).toBeCloseTo(100 * 1.49 + 2 * 6.49 + 4 * 21.9, 2);

  await page.locator('.js-finder-slip [type="submit"]').click();
  await expect(page.locator('#blockcart-modal')).toBeVisible();
  await page.goto('/koszyk?action=show');
  await expect(page.locator('.product-line')).toHaveCount(3);
  expect(zlotys(await page.locator('.cart-summary__subtotals .cart-summary__value').first().innerText())).toBeCloseTo(promised, 2);
});

test('an emptied number goes back to the one the prices are for', async ({ page }) => {
  await page.goto('/');
  await page.locator('.js-finder-count').fill('');
  await page.locator('.js-finder-slip [type="submit"]').click();
  await expect(page.locator('#blockcart-modal')).toBeVisible();
  await expect(page.locator('.js-finder-count')).toHaveValue('25');
  await expect(page.locator('.shop-cart__link')).toContainText('47,25');
});

test('three.js waits for the visitor', async ({ page }) => {
  const scripts = [];
  page.on('request', (request) => { if (request.url().includes('carton-scene')) scripts.push(request.url()); });
  await page.goto('/', { waitUntil: 'networkidle' });
  expect(scripts).toEqual([]);
  await expect(page.locator('.js-stage-picture img')).toBeVisible();
  await page.mouse.move(200, 300);
  await expect(page.locator('.js-stage-canvas')).toHaveAttribute('data-scene', 'resting', { timeout: 25_000 });
  expect(scripts).toHaveLength(1);
});

test.describe('without WebGL', () => {
  test.beforeEach(async ({ page }) => {
    await page.addInitScript(() => {
      const { getContext } = HTMLCanvasElement.prototype;
      HTMLCanvasElement.prototype.getContext = function withoutWebGl(kind, ...rest) {
        return kind.startsWith('webgl') ? null : getContext.call(this, kind, ...rest);
      };
    });
  });

  test('the picture stays and the finder works', async ({ page }) => {
    await page.goto('/');
    await page.mouse.move(200, 300);
    await expect(page.locator('.js-stage-lid')).toBeHidden();
    await measure(page, ['45', '25', '15']);
    await expect(page.locator('.js-finder-fit')).toContainText('50 × 30 × 20 cm');
    const picture = page.locator('.js-stage-picture img');
    await expect(picture).toHaveAttribute('src', /large_default/);
    await expect.poll(() => picture.evaluate((image) => image.naturalWidth)).toBeGreaterThan(400);
    const larger = await picture.getAttribute('src');
    await measure(page, ['27', '17', '12']);
    await expect(page.locator('.js-finder-fit')).toContainText('30 × 20 × 15 cm');
    await expect(picture).not.toHaveAttribute('src', larger);
  });
});
