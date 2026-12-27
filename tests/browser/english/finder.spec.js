import { expect, test } from '@playwright/test';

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

for (const width of [320, 360, 390]) {
  test(`shows whole numbers in both units at ${width} px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 664 });
    await page.goto('/');
    const sides = page.locator('.js-finder-side');
    for (const [index, side] of ['28.8', '26.8', '24.8'].entries()) await sides.nth(index).fill(side);
    for (const unit of ['in', 'cm']) {
      await page.getByRole('button', { name: unit, exact: true }).click();
      const cut = await sides.evaluateAll((fields) => fields.filter((field) => field.scrollWidth > field.clientWidth).map((field) => field.value));
      expect(cut, `in ${unit}`).toEqual([]);
    }
  });
}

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
