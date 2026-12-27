import { expect, test } from '@playwright/test';

const BOX = '/5-cardboard-box-30-x-20-x-15-cm.html';
const PAYMENT_PAGE = 'https://checkout.stripe.com/**';

/** Goes as far as the page of Stripe and gives the number of the session opened there. Nothing is paid. */
const openPaymentPage = async (page) => {
  await page.route(PAYMENT_PAGE, (route) => route.fulfill({ body: 'the page of Stripe' }));
  await page.goto(BOX);
  await page.locator('#quantity_wanted').fill('25');
  await page.locator('#add-to-cart-or-refresh [data-button-action="add-to-cart"]').click();
  await expect(page.locator('#blockcart-modal')).toBeVisible();
  await page.goto('/order');
  await page.locator('.demo-fill').click();
  await page.locator('[name="customer_privacy"]').check();
  await expect(page.locator('.delivery-option__carrier-name')).toHaveText(['InPost locker', 'Courier'], { timeout: 15_000 });
  await page.locator('#locker-point').selectOption('DEMO-LEE01');
  await page.locator('input[name="payment-option"]').first().check();
  await page.locator('[name^="conditions_to_approve"]').check();
  await page.locator('#opc-pay-button').click();
  await page.waitForURL(PAYMENT_PAGE, { timeout: 25_000 });
  return page.url().match(/cs_test_\w+/)[0];
};

test('coming back without having paid places no order and keeps the basket', async ({ page }) => {
  test.setTimeout(60_000);
  const session = await openPaymentPage(page);
  await page.goto(`/module/sandboxcard/back?session=${session}`);
  await expect(page).toHaveURL(/\/order$/);
  await expect(page.locator('.alert-danger')).toContainText('The payment didn\'t go through');
  await expect(page.locator('.shop-cart__link')).toContainText('£19.75');
});

test('the session of one visitor is worth nothing to another', async ({ page, browser }) => {
  test.setTimeout(60_000);
  const session = await openPaymentPage(page);
  const stranger = await browser.newPage();
  await stranger.goto('/trade-account');
  await stranger.getByRole('button', { name: 'Sign in as a demo company' }).click();
  await expect(stranger.locator('#business-list')).toBeVisible();
  // With an empty basket the checkout sends them on, and the answer of the shop would be lost.
  await stranger.locator('#business-list').fill('PT-BR-50;1');
  await stranger.getByRole('button', { name: 'Check the list' }).click();
  await stranger.locator('[name="submitAdd"]').click();
  await expect(stranger.locator('.product-line')).toHaveCount(1);
  await stranger.goto(`/module/sandboxcard/back?session=${session}`);
  await expect(stranger).toHaveURL(/\/order$/);
  // The owner of the basket would read here that the payment did not go through.
  await expect(stranger.locator('.alert-danger')).toHaveCount(0);
  await stranger.close();
});

test('an address made up by hand goes back to the checkout', async ({ request }) => {
  for (const session of ['', 'cs_live_123', 'cs_test_1%27%20OR%201', '../payment_intents']) {
    expect((await request.get(`/module/sandboxcard/back?session=${session}`)).url()).not.toContain('order-confirmation');
  }
});
