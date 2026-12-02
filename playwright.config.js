import { defineConfig } from '@playwright/test';
import { createHash, randomBytes } from 'node:crypto';

const baseURL = process.env.BASE_URL ?? 'http://127.0.0.1:8091';
const token = process.env.BANI_BROWSER_TOKEN ??= randomBytes(24).toString('hex');
const ready = createHash('sha256').update(token).digest('hex');

export default defineConfig({
    testDir: './tests/Browser',
    outputDir: './storage/framework/testing/browser',
    workers: 1,
    reporter: [
        ['list'],
        ['html', { open: 'never', outputFolder: './storage/framework/testing/browser-report' }],
        ['json', { outputFile: './storage/framework/testing/browser-run.json' }],
    ],
    webServer: {
        command: 'node tests/Browser/support/server.mjs',
        env: { BANI_BROWSER_BASE_URL: baseURL, BANI_BROWSER_TOKEN: token },
        url: new URL(`/__bani_browser_ready/${ready}`, baseURL).href,
        reuseExistingServer: false,
        timeout: 60_000,
    },
    use: {
        baseURL,
        channel: 'chrome',
        serviceWorkers: 'block',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
});
