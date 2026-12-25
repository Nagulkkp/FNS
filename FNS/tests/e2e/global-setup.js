import { chromium } from '@playwright/test';
import fs from 'fs';
import { AUTH_FILE, BASE_URL, FNS_ROOT, META_FILE, STATE_DIR, TEMP_EMAIL, TEMP_PASS, runPhpInline } from './helpers/env.js';

export default async function globalSetup(config) {
    fs.mkdirSync(STATE_DIR, { recursive: true });

    const rootEsc = FNS_ROOT.replace(/\\/g, '/');
    const emailEsc = TEMP_EMAIL.replace(/'/g, "\\'");
    const passEsc = TEMP_PASS.replace(/'/g, "\\'");
    const usesTempUser = !process.env.E2E_USER_EMAIL;

    const phpCode = `<?php
require '${rootEsc}/vendor/autoload.php';
$app = require_once '${rootEsc}/bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();

if (${usesTempUser ? 'true' : 'false'}) {
    App\\Models\\User::updateOrCreate(
        ['email' => '${emailEsc}'],
        [
            'name' => 'Playwright E2E Temp',
            'password' => bcrypt('${passEsc}'),
            'role' => 'super_admin',
            'status' => 'active',
        ]
    );
}

$loanIds = App\\Models\\Ledger::where('is_loan', true)->pluck('id');
$meta = [
    'usesTempUser' => ${usesTempUser ? 'true' : 'false'},
    'ids' => [
        'customer' => App\\Models\\Customer::visible()->value('id'),
        'supplier' => App\\Models\\Supplier::value('id'),
        'ledger' => App\\Models\\Ledger::where('is_loan', false)->value('id'),
        'loan' => App\\Models\\Ledger::where('is_loan', true)->where('status', 'active')->value('id')
            ?: App\\Models\\Ledger::where('is_loan', true)->value('id'),
        'txn' => App\\Models\\Transaction::where('is_active', true)->value('id'),
        'loan_disbursal' => App\\Models\\Transaction::where('transaction_type', 'credit')
            ->whereIn('ledger_id', $loanIds)
            ->value('id'),
        'area' => App\\Models\\Area::value('id'),
        'pdf_import' => App\\Models\\PdfImport::value('id'),
        'user' => App\\Models\\User::where('email', '!=', '${emailEsc}')->value('id')
            ?: App\\Models\\User::value('id'),
    ],
];

echo json_encode($meta);
`;

    const raw = runPhpInline(phpCode);
    const meta = JSON.parse(raw.slice(raw.indexOf('{')));
    fs.writeFileSync(META_FILE, JSON.stringify(meta, null, 2), 'utf8');

    const launchOptions = config.projects?.[0]?.use?.launchOptions || {};
    const browser = await chromium.launch({ headless: true, ...launchOptions });
    try {
        const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const page = await ctx.newPage();
        await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
        await page.fill('input[name="email"]', TEMP_EMAIL);
        await page.fill('input[name="password"]', TEMP_PASS);
        await Promise.all([
            page.waitForURL('**/dashboard**', { timeout: 20_000 }),
            page.click('button[type="submit"]'),
        ]);
        await ctx.storageState({ path: AUTH_FILE });
        await ctx.close();
    } finally {
        await browser.close();
    }
}
