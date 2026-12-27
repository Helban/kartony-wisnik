import { expect, test } from '@playwright/test';

test('a link sent to somebody brings the picture of this shop', { tag: '@once' }, async ({ page, request }) => {
  await page.goto('/');
  const picture = await page.locator('meta[property="og:image"]').getAttribute('content');
  expect(picture).toContain('wisnik-share.png');
  expect((await request.get(picture)).status()).toBe(200);
});

const CARTON = '/5-karton-klapowy-30-x-20-x-15-cm.html';
const zlotys = (text) => Number(text.replace(/[^\d,]/g, '').replace(',', '.'));

for (const [quantity, each] of [[24, 2.39], [25, 1.89], [100, 1.49]]) {
  test(`${quantity} pieces cost the same on the page and in the cart`, async ({ page }) => {
    await page.goto(CARTON);
    await expect(page.locator('.tiers__table tbody tr')).toHaveText([/od 1\s+2,39/, /od 25\s+1,89/, /od 100\s+1,49/]);
    await page.locator('#quantity_wanted').fill(String(quantity));
    await expect.poll(async () => zlotys(await page.locator('.price__amount').innerText())).toBe(each);
    await expect(page.locator('.price__total')).toContainText(`${quantity} szt.`);
    await page.locator('#add-to-cart-or-refresh [data-button-action="add-to-cart"]').click();
    await expect(page.locator('#blockcart-modal')).toBeVisible();
    await page.goto('/koszyk?action=show');
    const total = page.locator('.cart-summary__subtotals .cart-summary__value').first();
    expect(zlotys(await total.innerText())).toBeCloseTo(quantity * each, 2);
  });
}

test('the plus button moves the price to the next tier', async ({ page }) => {
  await page.goto(CARTON);
  await page.locator('#quantity_wanted').fill('24');
  await page.locator('.product-quantity .js-increment-button').click();
  await expect.poll(async () => zlotys(await page.locator('.price__amount').innerText())).toBe(1.89);
});

test('the locker filter keeps only cartons that fit', async ({ page }) => {
  await page.goto('/3-kartony-klapowe');
  await expect(page.locator('.card-product')).toHaveCount(13);
  const filters = page.locator('#search_filter_toggler');
  if (await filters.isVisible()) await filters.click();
  await page.getByLabel('A, mała').filter({ visible: true }).check();
  await expect(page.locator('.card-product')).toHaveCount(2);
  await expect(page.locator('.card-product__name')).toHaveText([/20\s×\s15\s×\s6/, /35\s×\s25\s×\s6/]);
});

test('the table on the home page hides cartons too big for a locker', async ({ page }) => {
  await page.goto('/');
  const rows = page.locator('.js-carton-row:visible');
  await expect(rows).toHaveCount(13);
  await page.getByRole('button', { name: 'B, średnia' }).click();
  await expect(rows).toHaveCount(6);
  await page.getByRole('button', { name: 'Wszystkie' }).click();
  await expect(rows).toHaveCount(13);
});

for (const [phrase, found] of [
  ['40 × 30', /40\s×\s30/],
  ['40x30', /40\s×\s30/],
  ['taśma papierowa', /Taśma papierowa/],
  ['KK-302015', /30\s×\s20\s×\s15/],
]) {
  test(`search for "${phrase}" starts with what was meant`, async ({ page }) => {
    await page.goto('/');
    await page.locator('#ps_searchbar_input').fill(phrase);
    await page.locator('#ps_searchbar_input').press('Enter');
    await expect(page.locator('.card-product__name').first()).toHaveText(found);
  });
}

test('a reduced price stands next to the lowest one of the 30 days before', async ({ page }) => {
  await page.goto('/18-tasma-papierowa-biala-50-mm-x-66-m.html');
  await expect(page.locator('.price')).toContainText('6,59');
  await expect(page.locator('.price s')).toContainText('7,29');
  await expect(page.locator('.price__lowest')).toContainText('6,99');
});
