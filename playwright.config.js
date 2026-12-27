import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: 'tests/browser',
  globalSetup: './tests/browser/global-setup.js',
  fullyParallel: true,
  expect: { timeout: 8_000 },
  use: { baseURL: process.env.SHOP_URL ?? 'http://localhost:8880', actionTimeout: 8_000, trace: 'retain-on-failure' },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'phone', use: { ...devices['Pixel 7'] } },
  ],
});
