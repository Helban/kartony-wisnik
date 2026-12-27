import { expect, test } from '@playwright/test';

const BOX = '/5-cardboard-box-30-x-20-x-15-cm.html';
const START = ['/', '/3-cardboard-boxes', BOX, '/trade-account', '/contact-us', '/login', '/basket?action=show', '/search?s=chair', '/no-such-page'];
/** Polish letters, and words that belong to the other shop or to American English. */
const FOREIGN = /\S*[ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]\S*|\b(carts?|cartons?|pcs|BLIK|NIP|tax (in|ex)cl|taxes)\b/i;

/** What is read out or shown in a tab counts as well: titles, labels and hints. */
const everyWordOf = (page) => page.evaluate(() => [
  document.title, document.body.innerText,
  ...[...document.querySelectorAll('[aria-label], [title], [placeholder], img[alt]')].flatMap((element) => (
    ['aria-label', 'title', 'placeholder', 'alt'].map((name) => element.getAttribute(name)))),
].filter(Boolean).join('\n'));

const pounds = (text) => Number(text.replace(/[^\d.]/g, ''));

test.describe('the finder', () => {
  test('switches to inches and back without losing the measure', async ({ page }) => {
    await page.goto('/');
    const sides = page.locator('.js-finder-side');
    await expect(page.locator('.js-finder-fit')).toHaveText(/30 × 20 × 15 cm fits, with 3\s×\s3\s×\s3\scm to spare/);
    await expect(page.locator('.js-finder-locker')).toHaveText('31 × 21 × 16 cm outside. Parcel locker: Medium.');

    await page.getByRole('button', { name: 'in', exact: true }).click();
    await expect(sides.first()).toHaveValue('10.6');
    await expect(page.locator('.js-finder-fit')).toHaveText(/11\.8 × 7\.9 × 5\.9 in fits, with 1\.2\s×\s1\.2\s×\s1\.2\sin to spare/);
    await expect(page.locator('.carton-finder__rule')).toContainText('We add 0.4 in to the length');

    await page.getByRole('button', { name: 'cm', exact: true }).click();
    await expect(sides.first()).toHaveValue('27');
    await expect(page.locator('.js-finder-total')).toHaveText('£19.75');
  });

  test('a change of one side in inches leaves the other two as they were typed', async ({ page }) => {
    await page.goto('/');
    const sides = page.locator('.js-finder-side');
    for (const [index, side] of ['29', '19', '14'].entries()) await sides.nth(index).fill(side);
    await expect(page.locator('.js-finder-name')).toHaveText('30 × 20 × 15 cm');
    await page.getByRole('button', { name: 'in', exact: true }).click();
    await sides.nth(2).fill('5.4');
    await expect(page.locator('.js-finder-name')).toHaveText('11.8 × 7.9 × 5.9 in');
  });

  test('an empty side does not stop the others from changing their unit', async ({ page }) => {
    await page.goto('/');
    const sides = page.locator('.js-finder-side');
    await sides.nth(2).fill('');
    await page.getByRole('button', { name: 'in', exact: true }).click();
    await expect(sides.first()).toHaveValue('10.6');
    await sides.nth(2).fill('4.7');
    await expect(page.locator('.js-finder-name')).toHaveText('11.8 × 7.9 × 5.9 in');
  });

  test('fits a phone with its switch', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 664 });
    await page.goto('/');
    const frame = await page.locator('.carton-finder__sides').boundingBox();
    for (const button of await page.locator('.js-finder-unit').all()) {
      const { x, width, height } = await button.boundingBox();
      expect(x + width).toBeLessThanOrEqual(frame.x + frame.width + 1);
      expect(height).toBeGreaterThanOrEqual(30);
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);
  });

  test('reads what is typed in inches', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: 'in', exact: true }).click();
    for (const [index, side] of ['12.6', '8.7', '1.8'].entries()) await page.locator('.js-finder-side').nth(index).fill(side);
    await expect(page.locator('.js-finder-name')).toHaveText('13.8 × 9.8 × 2.4 in');
    await expect(page.locator('.js-finder-locker')).toContainText('Parcel locker: Small');
  });
});

test('every page speaks British English and every link leads somewhere', async ({ page, request }) => {
  test.setTimeout(60_000);
  const addresses = new Set();
  await page.goto('/');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en-GB');
  const texts = await page.locator('footer a[href*="/content/"]').evaluateAll((all) => all.map((link) => link.getAttribute('href')));
  expect(texts).toHaveLength(6);
  for (const start of [...START, ...texts]) {
    await page.goto(start);
    expect((await everyWordOf(page)).match(FOREIGN)?.[0], `on ${start}`).toBeUndefined();
    expect(await page.content(), `on ${start}`).not.toMatch(/\{(page|url|company|img)[:}]/);
    const links = await page.locator('a').evaluateAll((all) => all.map((link) => link.getAttribute('href')));
    expect(links.filter((href) => !href || href === '#'), `on ${start}`).toEqual([]);
    const here = new URL(page.url());
    links.map((href) => new URL(href, here)).filter(({ origin, pathname }) => origin === here.origin && pathname !== here.pathname)
      .forEach(({ pathname, search }) => addresses.add(pathname + search));
  }
  const answers = await Promise.all([...addresses].map(async (address) => [address, (await request.get(address)).status()]));
  expect(addresses.size).toBeGreaterThan(25);
  expect(answers.filter(([, status]) => status !== 200)).toEqual([]);
});

test('a reduced product shows the earlier price and no European note', async ({ page }) => {
  await page.goto('/18-paper-tape-white-50-mm-x-66-m.html');
  await expect(page.locator('main')).toContainText('£2.80');
  await expect(page.locator('main')).toContainText('£3.10');
  await expect(page.locator('main')).not.toContainText('30 days');
});

test.describe('trade accounts', () => {
  test('a VAT number with a wrong digit stops the application', async ({ page }) => {
    await page.goto('/trade-account');
    await page.locator('[name="tax_number"]').fill('GB 123 4567 83');
    await page.getByRole('button', { name: 'Apply' }).click();
    await expect(page.locator('#business-tax_number-note')).toContainText('there are nine of them');
  });

  test('a ready company sees prices ex. VAT and orders from a list', async ({ page }) => {
    await page.goto('/trade-account');
    await page.getByRole('button', { name: 'Sign in as a demo company' }).click();
    await page.locator('#business-list').fill('BX-302015;300\nPT-BR-50\t6\nXX-1;5');
    await page.getByRole('button', { name: 'Check the list' }).click();
    await expect(page.locator('.business-check__problem')).toContainText('We have no product with this code.');
    const promised = pounds(await page.locator('.business-check tfoot td').innerText());
    await page.locator('[name="submitAdd"]').click();
    await expect(page.locator('.product-line')).toHaveCount(2);
    expect(pounds(await page.locator('.cart-summary__subtotals .cart-summary__value').first().innerText())).toBeCloseTo(promised, 2);
    await page.goto(BOX);
    await expect(page.locator('.price')).toContainText('ex. VAT');
    await page.goto('/');
    await expect(page.locator('.carton-finder__sum')).toContainText('Total ex. VAT');
    for (const address of ['/basket?action=show', '/order', '/order-from-a-list', '/my-account', '/order-history']) {
      await page.goto(address);
      await page.waitForLoadState('networkidle');
      expect((await everyWordOf(page)).match(FOREIGN)?.[0], `on ${address}`).toBeUndefined();
    }
  });
});
