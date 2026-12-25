import fs from 'fs';
import { AUTH_FILE, FNS_ROOT, META_FILE, TEMP_EMAIL, runPhpInline } from './helpers/env.js';

export default async function globalTeardown() {
    let usesTempUser = false;
    try {
        if (fs.existsSync(META_FILE)) {
            usesTempUser = !!JSON.parse(fs.readFileSync(META_FILE, 'utf8')).usesTempUser;
        }
    } catch {}

    if (usesTempUser) {
        const rootEsc = FNS_ROOT.replace(/\\/g, '/');
        const emailEsc = TEMP_EMAIL.replace(/'/g, "\\'");
        runPhpInline(`<?php
require '${rootEsc}/vendor/autoload.php';
$app = require_once '${rootEsc}/bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
App\\Models\\User::where('email', '${emailEsc}')->delete();
`);
    }

    try { fs.unlinkSync(AUTH_FILE); } catch {}
}
