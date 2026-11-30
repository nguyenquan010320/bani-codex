import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser',
    outputDir: './storage/framework/testing/browser',
    workers: 1,
    use: {
        baseURL: 'http://127.0.0.1:8092',
        channel: 'chrome',
        trace: 'retain-on-failure',
    },
});
