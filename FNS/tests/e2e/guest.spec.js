import { expect, test } from '@playwright/test';
import { screenshotPath } from './helpers/env.js';

const GUEST_PAGES = [
    ['/login', 'guest-login'],
    ['/register', 'guest-register'],
    ['/forgot-password', 'guest-forgot-password'],
];

const ERROR_PATTERN = /SQLSTATE|ErrorException|Fatal error|Ignition|Whoops, looks like something went wrong|Undefined variable|Undefined array key|Call to undefined/i;

test.describe('Guest Pages', () => {
    for (const [route, slug] of GUEST_PAGES) {
        test(`loads ${route} cleanly with screenshot`, async ({ page }, testInfo) => {
            const consoleErrors = [];
            const pageErrors = [];
            const failedLocal = [];

            page.on('console', (m) => { if (m.type() === 'error') consoleErrors.push(m.text()); });
            page.on('pageerror', (e) => pageErrors.push(String(e)));
            page.on('response', (res) => {
                if (res.status() >= 400 && res.url().startsWith(testInfo.project.use.baseURL)) {
                    failedLocal.push(`${res.status()} ${res.url()}`);
                }
            });

            const resp = await page.goto(route, { waitUntil: 'domcontentloaded' });
            expect(resp?.status(), `HTTP status for ${route}`).toBe(200);
            await page.waitForTimeout(350);

            const diag = await page.evaluate(() => ({
                text: (document.body?.innerText || '').slice(0, 3000),
                sw: document.documentElement.scrollWidth,
                sh: document.documentElement.scrollHeight,
                iw: window.innerWidth,
            }));

            const shotFile = screenshotPath(testInfo.project.name, slug);
            await page.screenshot({ path: shotFile, fullPage: diag.sh <= 4500 });
            await testInfo.attach(slug, { path: shotFile, contentType: 'image/png' });

            expect(diag.text, `Laravel error on ${route}`).not.toMatch(ERROR_PATTERN);
            expect(diag.sw - diag.iw, `Horizontal overflow on ${route} (${diag.sw}/${diag.iw})`).toBeLessThanOrEqual(4);
            expect(failedLocal, `Failed local requests on ${route}`).toEqual([]);
            expect(pageErrors, `Page errors on ${route}`).toEqual([]);
            expect(consoleErrors, `Console errors on ${route}`).toEqual([]);
        });
    }
});
