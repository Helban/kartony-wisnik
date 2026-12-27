import { expect, test } from '@playwright/test';

const START = [
  '/', '/3-kartony-klapowe', '/5-karton-klapowy-30-x-20-x-15-cm.html', '/konto-firmowe', '/kontakt', '/logowanie', '/koszyk?action=show',
  '/szukaj?s=nic-takiego', '/nie-ma-takiej-strony',
];

test('every link leads to a page that exists', async ({ page, request }) => {
  const addresses = new Set();
  await page.goto('/');
  const texts = await page.locator('footer a[href*="/content/"]').evaluateAll((all) => all.map((link) => link.getAttribute('href')));
  expect(texts).toHaveLength(6);
  for (const start of [...START, ...texts]) {
    await page.goto(start);
    expect(await page.content(), `on ${start}`).not.toMatch(/\{(page|url|company|img)[:}]/);
    const links = await page.locator('a').evaluateAll((all) => all.map((link) => [link.getAttribute('href'), link.outerHTML.slice(0, 120)]));
    const leadingNowhere = links.filter(([href]) => !href || href === '#').map(([, html]) => html);
    expect(leadingNowhere, `on ${start}`).toEqual([]);
    links
      .map(([href]) => new URL(href, page.url()))
      .filter((address) => address.origin === new URL(page.url()).origin && address.pathname !== new URL(page.url()).pathname)
      .forEach((address) => addresses.add(address.pathname + address.search));
  }

  const broken = [];
  await Promise.all([...addresses].map(async (address) => {
    const answer = await request.get(address);
    if (!answer.ok()) broken.push(`${answer.status()} ${address}`);
    else if (/<b>(Warning|Notice|Deprecated)<\/b>/.test(await answer.text())) broken.push(`PHP complains on ${address}`);
  }));
  expect(addresses.size).toBeGreaterThan(25);
  expect(broken).toEqual([]);
});
