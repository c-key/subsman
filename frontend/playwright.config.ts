import {defineConfig} from '@playwright/test';

export default defineConfig({
  testDir: 'e2e',
  outputDir: '../build/e2e/results',
  workers: 1, // One PHP process and shared accounts.
  forbidOnly: !!process.env.CI,
  use: {
    baseURL: 'http://127.0.0.1:8099',
    locale: 'de-DE',
    channel: process.env.E2E_CHANNEL, // For example "msedge" to use an installed browser.
    screenshot: 'only-on-failure',
  },
  webServer: [
    {command: 'node e2e/server.js', url: 'http://127.0.0.1:8099/index.html', reuseExistingServer: false},
    // The design editor only exists in the development server.
    {command: 'npx vite --host 127.0.0.1 --port 8098 --strictPort', url: 'http://127.0.0.1:8098/designer/', reuseExistingServer: false},
  ],
});
