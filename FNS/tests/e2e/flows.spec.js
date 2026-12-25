import { expect, test } from '@playwright/test';
import { AUTH_FILE, loadMeta, screenshotPath } from './helpers/env.js';

test.use({ storageState: AUTH_FILE });

test.describe('Core Interactive Flows', () => {
    test('AJAX JSON & HTML endpoints respond 200', async ({ page }) => {
        const ids = loadMeta().ids || {};
        await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });

        const endpoints = [
            ['/dashboard/secondary', 'application/json'],
            ['/collections/quick-customers?q=a', 'application/json'],
            ['/customers/sync-unpaid-nill/preview', 'application/json'],
        ];
        if (ids.loan) endpoints.push([`/collections/${ids.loan}/today-entries`, 'application/json']);
        if (ids.customer) endpoints.push([`/customers/${ids.customer}/panel`, 'text/html']);

        for (const [ep, expectedCt] of endpoints) {
            const res = await page.evaluate(async (url) => {
                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json, text/html' },
                });
                const text = await r.text();
                return { status: r.status, ct: r.headers.get('content-type') || '', len: text.length };
            }, ep);

            expect(res.status, `AJAX status for ${ep}`).toBe(200);
            expect(res.ct, `AJAX content-type for ${ep}`).toContain(expectedCt);
            expect(res.len, `AJAX body length for ${ep}`).toBeGreaterThan(0);
        }
    });

    test('Customer profile table columns match header count (desktop)', async ({ page }, testInfo) => {
        const ids = loadMeta().ids || {};
        test.skip(testInfo.project.name !== 'desktop' || !ids.customer, 'Desktop-only table check');

        await page.goto(`/customers/${ids.customer}`, { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(400);

        const check = await page.evaluate(() => {
            const tbl = document.querySelector('#txn-table-body')?.closest('table');
            if (!tbl) return { found: false };
            const thCount = tbl.querySelectorAll('thead tr th').length;
            const mismatches = [];
            tbl.querySelectorAll('tbody tr').forEach((tr, i) => {
                const tds = [...tr.querySelectorAll('td')];
                const colSum = tds.reduce((s, td) => s + parseInt(td.getAttribute('colspan') || '1', 10), 0);
                if (colSum !== thCount) mismatches.push({ row: i, colSum, thCount, loanId: tr.getAttribute('data-loan-id') });
            });
            return { found: true, thCount, mismatches };
        });

        expect(check.found).toBe(true);
        expect(check.mismatches).toEqual([]);
    });

    test('Daily Collection DOM & Quick Collect modal', async ({ page }, testInfo) => {
        await page.goto('/collections', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(600);

        const dom = await page.evaluate(() => ({
            hasGpsBtn: !!document.querySelector('#gpsTrackBtn'),
            hasGlobalDate: !!document.querySelector('#dcGlobalEntryDate'),
            hasActionMenu: !!document.querySelector('#collSharedActionMenu'),
        }));

        expect(dom.hasGpsBtn).toBe(true);
        expect(dom.hasGlobalDate).toBe(true);
        expect(dom.hasActionMenu).toBe(true);

        const trigger = page.locator('[data-bs-target="#quickCollectModal"]:visible').first();
        if (await trigger.count()) {
            await trigger.click();
            await page.waitForTimeout(450);
            await expect(page.locator('#quickCollectModal')).toBeVisible();
            const shotFile = screenshotPath(testInfo.project.name, 'flow-quick-collect-modal');
            await page.screenshot({ path: shotFile, fullPage: false });
            await testInfo.attach('quick-collect-modal', { path: shotFile, contentType: 'image/png' });
            await page.keyboard.press('Escape');
        }
    });

    test('PJAX navigation Dashboard -> Customers works with zero JS errors', async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Desktop sidebar PJAX navigation check');

        const pageErrors = [];
        page.on('pageerror', (e) => pageErrors.push(String(e)));

        await page.goto('/collections', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(500);

        await page.locator('a[href$="/dashboard"]:visible').first().click();
        await page.waitForURL('**/dashboard**', { timeout: 10_000 });
        await page.waitForTimeout(1000);
        await expect(page.locator('#monthlyChart')).toBeVisible();

        await page.locator('a[href$="/customers"]:visible').first().click();
        await page.waitForURL('**/customers**', { timeout: 10_000 });
        await page.waitForTimeout(600);

        expect(pageErrors).toEqual([]);
    });

    test('Mobile bottom nav & sheet switcher modal', async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'mobile', 'Mobile shell check');

        await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(600);

        const shell = await page.evaluate(() => {
            const bnav = document.querySelector('.bottom-nav, nav.mobile-bottom-nav, #bottomNav');
            return {
                hasBottomNav: !!bnav,
                visible: bnav ? getComputedStyle(bnav).display !== 'none' : false,
                hasSheetTrigger: !!document.querySelector('[data-bs-target="#sheetSwitcherModal"]'),
                hasSearchTrigger: !!document.querySelector('[data-bs-target="#quickSearchModal"]'),
            };
        });

        expect(shell.hasBottomNav).toBe(true);
        expect(shell.visible).toBe(true);
        expect(shell.hasSheetTrigger).toBe(true);
        expect(shell.hasSearchTrigger).toBe(true);

        await page.locator('[data-bs-target="#sheetSwitcherModal"]:visible').first().click();
        await page.waitForTimeout(350);
        await expect(page.locator('#sheetSwitcherModal')).toBeVisible();
        const shotFile = screenshotPath(testInfo.project.name, 'flow-sheet-switcher-modal');
        await page.screenshot({ path: shotFile, fullPage: false });
        await testInfo.attach('sheet-switcher-modal', { path: shotFile, contentType: 'image/png' });
    });
});
