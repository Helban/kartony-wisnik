import { expect, test } from '@playwright/test';

const SMALL = '/5-karton-klapowy-30-x-20-x-15-cm.html';
const LARGE = '/8-karton-klapowy-40-x-30-x-20-cm.html';

const openCheckout = async (page, product, quantity = '25') => {
  await page.goto(product);
  await page.locator('#quantity_wanted').fill(quantity);
  await page.locator('#add-to-cart-or-refresh [data-button-action="add-to-cart"]').click();
  await expect(page.locator('#blockcart-modal')).toBeVisible();
  await page.goto('/zamowienie');
};

const fillInDetails = async (page) => {
  await page.locator('.demo-fill').click();
  await page.locator('[name="customer_privacy"]').check();
  await expect(page.locator('input[name="delivery_option"]').first()).toBeVisible({ timeout: 15_000 });
};

const payWithBlik = async (page, code) => {
  await page.locator('input[name="payment-option"]').first().check();
  await page.locator('#blik-code').fill(code);
  await page.locator('[name^="conditions_to_approve"]').check();
  await page.locator('#opc-pay-button').click();
};

test('a guest buys with a parcel locker and test BLIK', async ({ page }) => {
  test.setTimeout(90_000);
  await openCheckout(page, SMALL);
  await fillInDetails(page);
  await expect(page.locator('.delivery-option__carrier-name')).toHaveText(['Paczkomat InPost', 'Kurier']);
  await page.locator('input[name="delivery_option"]').first().check();

  await payWithBlik(page, '123456');
  await expect(page).toHaveURL(/zamowienie/);
  expect(await page.locator('#locker-point').evaluate((list) => list.validity.valueMissing)).toBe(true);

  await page.locator('#locker-point').selectOption('POKAZ-LOD01');
  await page.locator('#opc-pay-button').click();
  await expect(page).toHaveURL(/potwierdzenie-zamowienia/, { timeout: 25_000 });
  await expect(page.locator('.locker-point')).toContainText('POKAZ-LOD01');
  await expect(page.locator('main')).toContainText('60,15');
  await expect(page.locator('main')).not.toContainText('e-mail została wysłana');
  await expect(page.locator('.js-blik-status')).toHaveAttribute('data-state', 'paid', { timeout: 60_000 });

  const status = await page.locator('.js-blik-status').getAttribute('data-url');
  expect((await page.request.get(status)).status()).toBe(200);
  const withWrongKey = status.replace(/key=\w+/, `key=${'0'.repeat(32)}`);
  expect(withWrongKey).not.toBe(status);
  expect((await page.request.get(withWrongKey)).status()).toBe(404);
});

/** The browser stops these by itself, so the request goes past it. */
const payPastTheForm = async (page, fields) => {
  const token = await page.evaluate(() => window.prestashop.static_token);
  const answer = await page.request.post('/module/sandboxblik/pay', { form: { token, attempt: '1', ...fields } });
  return answer.url();
};

test('the shop itself refuses an order without a delivery, a locker or a whole code', { tag: '@once' }, async ({ page }) => {
  await openCheckout(page, SMALL);
  await fillInDetails(page);
  await page.waitForTimeout(1500);
  expect(await payPastTheForm(page, { blik_code: '12345' })).toMatch(/\/zamowienie$/);
  expect(await payPastTheForm(page, { blik_code: '123456' })).toMatch(/\/zamowienie$/);

  await page.goto('/zamowienie');
  await expect(page.locator('.shop-cart__link')).toContainText('47,25');
});

test('a carton too large when folded goes by courier, which needs no locker', async ({ page }) => {
  await openCheckout(page, LARGE);
  await fillInDetails(page);
  await expect(page.locator('.delivery-option__carrier-name')).toHaveText(['Kurier']);
  await payWithBlik(page, '654 321');
  await expect(page).toHaveURL(/potwierdzenie-zamowienia/, { timeout: 25_000 });
  await expect(page.locator('.locker-point')).toHaveCount(0);
});

test('a code with a missing digit places no order', async ({ page }) => {
  await openCheckout(page, LARGE);
  await fillInDetails(page);
  await payWithBlik(page, '12345');
  await page.waitForTimeout(2500);
  await expect(page).toHaveURL(/zamowienie(?!-)/);
  await expect(page.locator('.shop-cart__link')).toContainText('77,25');
});

test('one click lets a visitor in as an approved company', async ({ page }) => {
  await page.goto('/konto-firmowe');
  await page.getByRole('button', { name: 'Wejdź jako firma' }).click();
  await expect(page).toHaveURL(/zamowienie-z-listy/);
  await expect(page.locator('#business-list')).toHaveValue(/XX-000000/);
  await page.locator('[name="submitCheck"]').click();
  await expect(page.locator('.business-check__problem')).toHaveCount(1);
  await page.locator('[name="submitAdd"]').click();
  await expect(page.locator('.cart-summary__totals, .js-cart-summary-totals').first()).toContainText('netto');
});

test('search engines get the product without a price', { tag: '@once' }, async ({ request }) => {
  const page = await (await request.get(SMALL)).text();
  const facts = [...page.matchAll(/<script type="application\/ld\+json">(.*?)<\/script>/gs)].map(([, json]) => JSON.parse(json));
  const product = facts.find((entry) => entry['@type'] === 'Product');
  expect(product.name).toMatch(/^Karton klapowy 30\s×\s20\s×\s15\scm$/);
  expect(product.offers).toBeUndefined();
});
