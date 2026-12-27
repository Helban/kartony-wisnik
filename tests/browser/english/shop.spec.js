import { expect, test } from '@playwright/test';

const BOX = '/5-cardboard-box-30-x-20-x-15-cm.html';
const START = ['/', '/3-cardboard-boxes', '/4-tape', '/5-void-fill', '/6-mailers', BOX, '/trade-account', '/contact-us', '/login', '/basket?action=show', '/search?s=chair', '/no-such-page'];
/** Polish letters, and words that belong to the other shop or to American English. */
const FOREIGN = /\S*[ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]\S*|\b(carts?|cartons?|pcs|BLIK|NIP|tax (in|ex)cl|taxes)\b/i;

/** What is read out or shown in a tab counts as well: titles, labels and hints. */
const everyWordOf = (page) => page.evaluate(() => [
  document.title, document.body.innerText,
  ...[...document.querySelectorAll('[aria-label], [title], [placeholder], img[alt]')].flatMap((element) => (
    ['aria-label', 'title', 'placeholder', 'alt'].map((name) => element.getAttribute(name)))),
].filter(Boolean).join('\n'));

/** Links that sign the company out or take a product out of the basket. */
const CHANGES_SOMETHING = /mylogout|[?&](delete|update|op)=/;

const pounds = (text) => Number(text.replace(/[^\d.]/g, ''));

test('every page speaks British English and every link leads somewhere', async ({ page, request }) => {
  test.setTimeout(60_000);
  const addresses = new Set();
  await page.goto('/');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en-GB');
  await expect(page.locator('.shop-credit a')).toHaveAttribute('href', 'https://helban.dev/en/');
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
      const links = await page.locator('a[href]').evaluateAll((all) => all.map((link) => link.href).filter((href) => href.startsWith(window.location.origin)));
      for (const link of new Set(links.filter((href) => !CHANGES_SOMETHING.test(href)).map((href) => href.split('#')[0]))) {
        expect((await page.request.get(link)).status(), `${link}, on ${address}`).toBeLessThan(400);
      }
    }
    await page.goto('/order');
    await expect(page.locator('.opc-address-item').first()).toContainText('Leeds LS1 4CV');
    const withVat = page.locator('.js-cart-summary-totals .cart-summary__line', { hasText: 'inc. VAT' }).locator('.cart-summary__value');
    await expect(page.locator('#opc-pay-amount')).toHaveText(await withVat.textContent());
  });
});
