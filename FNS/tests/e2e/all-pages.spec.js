import { expect, test } from '@playwright/test';
import { AUTH_FILE, loadMeta, screenshotPath } from './helpers/env.js';

const ERROR_PATTERN = /SQLSTATE|ErrorException|Fatal error|Ignition|Whoops, looks like something went wrong|Undefined variable|Undefined array key|Call to undefined/i;

const PAGE_SPECS = [
    { slug: 'dashboard', path: () => '/dashboard', waitMs: 1400 },
    { slug: 'customers', path: () => '/customers', waitMs: 600 },
    { slug: 'customers-create', path: () => '/customers/create', waitMs: 500 },
    { slug: 'customer-show', path: (ids) => ids.customer && `/customers/${ids.customer}`, waitMs: 500 },
    { slug: 'customer-edit', path: (ids) => ids.customer && `/customers/${ids.customer}/edit`, waitMs: 500 },
    { slug: 'customer-inactive-txns', path: (ids) => ids.customer && `/customers/${ids.customer}/inactive-transactions`, waitMs: 400 },
    { slug: 'customers-report', path: () => '/customers/report', waitMs: 600 },
    { slug: 'suppliers', path: () => '/suppliers', waitMs: 400 },
    { slug: 'suppliers-create', path: () => '/suppliers/create', waitMs: 400 },
    { slug: 'supplier-show', path: (ids) => ids.supplier && `/suppliers/${ids.supplier}`, waitMs: 400 },
    { slug: 'supplier-edit', path: (ids) => ids.supplier && `/suppliers/${ids.supplier}/edit`, waitMs: 400 },
    { slug: 'ledgers', path: () => '/ledgers', waitMs: 400 },
    { slug: 'ledgers-create', path: () => '/ledgers/create', waitMs: 400 },
    { slug: 'ledger-show', path: (ids) => ids.ledger && `/ledgers/${ids.ledger}`, waitMs: 400 },
    { slug: 'loans-create', path: () => '/loans/create', waitMs: 400 },
    { slug: 'loan-show', path: (ids) => ids.loan && `/loans/${ids.loan}`, waitMs: 400 },
    { slug: 'loan-edit', path: (ids) => ids.loan && `/loans/${ids.loan}/edit`, waitMs: 400 },
    { slug: 'collections', path: () => '/collections', waitMs: 600 },
    { slug: 'transactions', path: () => '/transactions', waitMs: 500 },
    { slug: 'transactions-create', path: () => '/transactions/create', waitMs: 400 },
    { slug: 'txn-edit', path: (ids) => (ids.loan_disbursal || ids.txn) && `/transactions/${ids.loan_disbursal || ids.txn}/edit`, waitMs: 400 },
    { slug: 'reports', path: () => '/reports', waitMs: 500 },
    { slug: 'route-map-collection', path: () => '/reports/today-collections', waitMs: 1100 },
    { slug: 'route-map-customer', path: () => '/reports/today-collections?route_mode=customer', waitMs: 1100 },
    { slug: 'reminders', path: () => '/reminders', waitMs: 400 },
    { slug: 'reminders-create', path: () => '/reminders/create', waitMs: 400 },
    { slug: 'areas', path: () => '/areas', waitMs: 400 },
    { slug: 'areas-create', path: () => '/areas/create', waitMs: 400 },
    { slug: 'area-edit', path: (ids) => ids.area && `/areas/${ids.area}/edit`, waitMs: 400 },
    { slug: 'sheets', path: () => '/sheets', waitMs: 400 },
    { slug: 'users', path: () => '/users', waitMs: 400 },
    { slug: 'users-create', path: () => '/users/create', waitMs: 400 },
    { slug: 'user-edit', path: (ids) => ids.user && `/users/${ids.user}/edit`, waitMs: 400 },
    { slug: 'import', path: () => '/import', waitMs: 400 },
    { slug: 'import-verify', path: (ids) => ids.pdf_import && `/import/verify/${ids.pdf_import}`, waitMs: 500 },
    { slug: 'settings', path: () => '/settings', waitMs: 400 },
    { slug: 'profile', path: () => '/profile', waitMs: 400 },
];

test.use({ storageState: AUTH_FILE });

test.describe('All Authenticated Pages Regression', () => {
    for (const spec of PAGE_SPECS) {
        test(`${spec.slug}`, async ({ page }, testInfo) => {
            const ids = loadMeta().ids || {};
            const route = spec.path(ids);
            test.skip(!route, `No sample record found for ${spec.slug}`);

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
            await page.waitForTimeout(spec.waitMs);

            const diag = await page.evaluate(() => ({
                text: (document.body?.innerText || '').slice(0, 3000),
                sw: document.documentElement.scrollWidth,
                sh: document.documentElement.scrollHeight,
                iw: window.innerWidth,
                brokenImgs: [...document.querySelectorAll('img')]
                    .filter((img) => !img.complete || img.naturalWidth === 0)
                    .map((img) => img.getAttribute('src') || '(no src)'),
            }));

            // Avoid unreadable ultra-tall images (e.g. 390x47000px) in IDEs/viewers,
            // and prevent fixed bottom-nav from slicing across the middle of full-page mobile shots.
            const useFullPage = diag.sh <= 4500;
            if (useFullPage) {
                await page.evaluate(() => {
                    const bnav = document.querySelector('.bottom-nav, nav.mobile-bottom-nav, #bottomNav');
                    if (bnav) {
                        bnav.dataset.origPos = bnav.style.position;
                        bnav.style.position = 'static';
                    }
                });
            }
            const shotFile = screenshotPath(testInfo.project.name, spec.slug);
            await page.screenshot({ path: shotFile, fullPage: useFullPage });
            if (useFullPage) {
                await page.evaluate(() => {
                    const bnav = document.querySelector('.bottom-nav, nav.mobile-bottom-nav, #bottomNav');
                    if (bnav && 'origPos' in bnav.dataset) {
                        bnav.style.position = bnav.dataset.origPos;
                        delete bnav.dataset.origPos;
                    }
                });
            }
            await testInfo.attach(spec.slug, { path: shotFile, contentType: 'image/png' });

            expect(diag.text, `Laravel error on ${route}`).not.toMatch(ERROR_PATTERN);
            expect(diag.sw - diag.iw, `Horizontal overflow on ${route} (${diag.sw}/${diag.iw})`).toBeLessThanOrEqual(4);
            expect(diag.brokenImgs, `Broken images on ${route}`).toEqual([]);
            expect(failedLocal, `Failed local requests on ${route}`).toEqual([]);
            expect(pageErrors, `Page errors on ${route}`).toEqual([]);
            expect(consoleErrors, `Console errors on ${route}`).toEqual([]);
        });
    }
});
