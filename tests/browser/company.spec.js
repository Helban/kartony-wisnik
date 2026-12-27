import { expect, test } from '@playwright/test';

const PANEL = { url: '/admin-dev/', email: 'admin@example.com', password: 'local-only-panel' };
const zlotys = (text) => Number(text.replace(/[^\d,]/g, '').replace(',', '.'));

const applyForAccount = async (page, email, nip = '123-456-32-18') => {
  await page.goto('/konto-firmowe');
  const answers = { tax_number: nip, company: 'Sklep Testowy sp. z o.o.', firstname: 'Anna', lastname: 'Nowak', email, password: 'kartony-na-wtorek-7' };
  for (const [field, answer] of Object.entries(answers)) await page.locator(`.business-form [name="${field}"]`).fill(answer);
  await page.locator('[name="submitApplication"]').click();
};

const approve = async (browser, email) => {
  const panel = await browser.newPage();
  await panel.goto(PANEL.url);
  await panel.locator('[name="email"], [name="login[email]"]').first().fill(PANEL.email);
  await panel.locator('[type="password"]').fill(PANEL.password);
  await panel.getByRole('button', { name: 'Zaloguj się' }).click();
  await panel.waitForURL(/token/);
  await panel.goto(await panel.locator('a[href*="AdminBusinessAccounts"]').first().getAttribute('href'));
  await panel.locator('tr', { hasText: email }).getByText('Zatwierdź').click();
  await expect(panel.locator('tr', { hasText: email })).toContainText('zatwierdzone');
  await panel.close();
};

test('a wrong tax number stops the application', async ({ page }) => {
  await applyForAccount(page, 'nikt@example.com', '123-456-32-19');
  await expect(page.locator('#business-tax_number-note')).toContainText('błędny');
  await expect(page.locator('[name="company"]')).toHaveValue('Sklep Testowy sp. z o.o.');
});

test('a company waits for approval, then sees net prices and orders from a list', async ({ page, browser }, info) => {
  const email = `firma-${info.project.name}-${Date.now()}@example.com`;
  await applyForAccount(page, email);
  await expect(page.locator('.business-state')).toContainText('Mamy Twoje zgłoszenie');
  await page.goto('/zamowienie-z-listy');
  await expect(page.locator('#business-list')).toHaveCount(0);
  await page.goto('/5-karton-klapowy-30-x-20-x-15-cm.html');
  await expect(page.locator('.price')).toContainText(/2,39.*brutto/s);

  await approve(browser, email);
  await page.reload();
  await expect(page.locator('.price')).toContainText(/1,79.*netto/s);
  await expect(page.locator('.tiers__table tbody tr')).toHaveCount(4);

  await page.goto('/zamowienie-z-listy');
  await page.locator('#business-list').fill('Symbol;Ilość\nkk-302015;300\nTP-BR-50\t6\nXX-1;5\nKK-302015;dużo');
  await page.locator('[name="submitCheck"]').click();
  await expect(page.locator('.business-check__problem')).toContainText('XX-1');
  await expect(page.locator('.business-check li')).toContainText('wiersz 5');
  const promised = zlotys(await page.locator('.business-check tfoot td').innerText());
  await page.locator('[name="submitAdd"]').click();
  await expect(page.locator('.product-line')).toHaveCount(2);
  expect(zlotys(await page.locator('.cart-summary__subtotals .cart-summary__value').first().innerText())).toBeCloseTo(promised, 2);
});

test('a company that waits cannot order from a list, also when the form is sent straight to it', { tag: '@once' }, async ({ page }, info) => {
  await applyForAccount(page, `czeka-${info.project.name}-${Date.now()}@example.com`);
  await expect(page.locator('.business-state')).toContainText('Mamy Twoje zgłoszenie');
  const token = await page.evaluate(() => window.prestashop.static_token);
  const answer = await page.request.post('/zamowienie-z-listy', { form: { token, list: 'KK-302015;10', submitAdd: '1' } });
  expect(await answer.text()).toContain('Zamówienie z listy jest dla zatwierdzonych kont firmowych');
  expect(await (await page.request.get('/koszyk?action=show')).text()).not.toContain('Karton klapowy 30');
});

test.describe('a ready company', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/konto-firmowe');
    await page.getByRole('button', { name: 'Wejdź jako firma' }).click();
    await expect(page.locator('#business-list')).toBeVisible();
  });

  const send = async (page, list) => {
    await page.goto('/zamowienie-z-listy');
    await page.locator('#business-list').fill(list);
    await page.locator('[name="submitCheck"]').click();
  };

  test('the finder and the table say that prices are net', { tag: '@once' }, async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('.carton-finder__sum')).toContainText('Razem netto');
    await expect(page.locator('.carton-table__hint')).toContainText('Ceny są netto.');
  });

  test('the pages of an account lead somewhere, the order from a list too', { tag: '@once' }, async ({ page }) => {
    await page.goto('/moje-konto');
    await expect(page.locator('main, #wrapper').getByRole('link', { name: 'Zamówienie z listy' }).first()).toBeVisible();
    const addresses = new Set();
    for (const start of ['/moje-konto', '/zamowienie-z-listy', '/adresy', '/historia-zamowien']) {
      expect((await page.goto(start)).url(), 'no way round through the sign-in page').toContain(start);
      const links = await page.locator('a').evaluateAll((all) => all.map((link) => link.getAttribute('href')));
      expect(links.filter((href) => !href || href === '#'), `on ${start}`).toEqual([]);
      links.map((href) => new URL(href, page.url())).filter(({ origin, search }) => origin === new URL(page.url()).origin && !search.includes('logout'))
        .forEach(({ pathname, search }) => addresses.add(pathname + search));
    }
    for (const address of addresses) {
      const answer = await page.request.get(address);
      expect(answer.status(), address).toBe(200);
      expect(await answer.text(), `PHP complains on ${address}`).not.toMatch(/<b>(Warning|Notice|Deprecated)<\/b>/);
    }
  });

  test('a row with markup is shown as text', { tag: '@once' }, async ({ page }) => {
    await send(page, 'KK-302015;1\n<img src=x onerror=alert(1)>');
    await expect(page.locator('.business-check li')).toContainText('<img src=x onerror=alert(1)>');
    await expect(page.locator('.business-check img')).toHaveCount(0);
  });

  test('pieces already in the cart count against the stock', { tag: '@once' }, async ({ page }) => {
    await send(page, 'KK-302015;3000');
    await page.locator('[name="submitAdd"]').click();
    await expect(page.locator('.product-line')).toHaveCount(1);
    await send(page, 'KK-302015;3000\nTP-BR-50;6');
    await expect(page.locator('.business-check__problem')).toContainText(/jeszcze (1\d{3}|2000) szt\./);
  });

  test('a promotion never makes a company pay more than a visitor', { tag: '@once' }, async ({ page }) => {
    await page.goto('/18-tasma-papierowa-biala-50-mm-x-66-m.html');
    const net = zlotys(await page.locator('.price__amount').innerText());
    expect(net).toBeLessThan(6.59 / 1.23);
  });
});

test('the pay button says what the company will pay, with tax', { tag: '@once' }, async ({ page }) => {
  await page.goto('/konto-firmowe');
  await page.getByRole('button', { name: 'Wejdź jako firma' }).click();
  await page.locator('#business-list').fill('KB-C13;5');
  await page.getByRole('button', { name: 'Sprawdź listę' }).click();
  await page.locator('[name="submitAdd"]').click();
  await page.goto('/zamowienie');
  const withTax = page.locator('.js-cart-summary-totals .cart-summary__line', { hasText: 'brutto' }).locator('.cart-summary__value');
  const byLocker = await withTax.textContent();
  await expect(page.locator('#opc-pay-amount')).toHaveText(byLocker);
  await page.locator('input[name^="delivery_option"]').last().check();
  await expect(withTax).not.toHaveText(byLocker);
  await expect(page.locator('#opc-pay-amount')).toHaveText(await withTax.textContent());
});
