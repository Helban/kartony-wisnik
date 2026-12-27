import { defineConfig, devices } from '@playwright/test';

const ENGLISH = '**/english/*.spec.js';

export default defineConfig({
  testDir: 'tests/browser',
  globalSetup: './tests/browser/global-setup.js',
  fullyParallel: true,
  expect: { timeout: 8_000 },
  use: { baseURL: process.env.SHOP_URL ?? 'http://localhost:8880', actionTimeout: 8_000, trace: 'retain-on-failure' },
  projects: [
    { name: 'desktop', testIgnore: ENGLISH, use: { ...devices['Desktop Chrome'] } },
    // "@once" marks what the server decides: it is the same on every screen and would use up the hourly limits twice.
    { name: 'phone', testIgnore: ENGLISH, grepInvert: /@once/, use: { ...devices['Pixel 7'] } },
    // Cherrybarrow Boxes: what differs from the Polish shop. "npx playwright test --project=english"
    { name: 'english', testMatch: ENGLISH, use: { ...devices['Desktop Chrome'], locale: 'en-GB', baseURL: process.env.BOXES_URL ?? 'http://localhost:8890' } },
  ],
});
