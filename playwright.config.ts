import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Playwright',
    timeout: 30_000,
    expect: { timeout: 5_000 },
    forbidOnly: !!process.env['CI'],
    retries: process.env['CI'] ? 2 : 0,
    ...(process.env['CI'] ? { workers: 2 } : {}),
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: process.env['PLAYWRIGHT_BASE_URL'] ?? 'http://127.0.0.1:8000',
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [
        { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'mobile', use: { ...devices['iPhone 14'] } },
        { name: 'tablet', use: { ...devices['iPad (gen 7)'] } },
    ],
});
