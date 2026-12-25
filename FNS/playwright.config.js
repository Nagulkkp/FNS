import { defineConfig } from '@playwright/test';
import fs from 'fs';
import path from 'path';

const BASE_URL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8099';

function findLocalChromium() {
    if (process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH) {
        return process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;
    }
    const localAppData = process.env.LOCALAPPDATA;
    if (!localAppData) return undefined;
    const msPw = path.join(localAppData, 'ms-playwright');
    if (!fs.existsSync(msPw)) return undefined;

    const dirs = fs.readdirSync(msPw)
        .filter((d) => d.startsWith('chromium-'))
        .sort()
        .reverse();

    for (const d of dirs) {
        const candidate = path.join(msPw, d, 'chrome-win64', 'chrome.exe');
        if (fs.existsSync(candidate)) return candidate;
    }
    return undefined;
}

const executablePath = findLocalChromium();

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 45_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [
        ['list'],
        ['html', { outputFolder: 'playwright-report', open: 'never' }],
    ],
    globalSetup: './tests/e2e/global-setup.js',
    globalTeardown: './tests/e2e/global-teardown.js',
    use: {
        baseURL: BASE_URL,
        headless: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        launchOptions: executablePath ? { executablePath } : {},
    },
    projects: [
        {
            name: 'desktop',
            use: {
                viewport: { width: 1440, height: 900 },
                isMobile: false,
                hasTouch: false,
            },
        },
        {
            name: 'mobile',
            use: {
                viewport: { width: 390, height: 844 },
                isMobile: true,
                hasTouch: true,
            },
        },
    ],
});
