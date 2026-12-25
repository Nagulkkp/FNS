import { execFileSync } from 'child_process';
import fs from 'fs';
import os from 'os';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

export const FNS_ROOT = path.resolve(__dirname, '../../..');
export const STATE_DIR = path.resolve(__dirname, '../.state');
export const META_FILE = path.join(STATE_DIR, 'meta.json');
export const AUTH_FILE = path.join(STATE_DIR, 'auth.json');
export const SHOTS_DIR = path.resolve(__dirname, '../screenshots');
export const BASE_URL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8099';

export const TEMP_EMAIL = process.env.E2E_USER_EMAIL || 'pw_e2e_temp@fns.local';
export const TEMP_PASS = process.env.E2E_USER_PASSWORD || 'PwE2e#2026!Safe';

export function resolvePhp() {
    const herdPhp = path.join(os.homedir(), '.config', 'herd', 'bin', 'php84', 'php.exe');
    if (fs.existsSync(herdPhp)) {
        const srcIni = path.join(path.dirname(herdPhp), 'php.ini');
        if (fs.existsSync(srcIni)) {
            fs.mkdirSync(STATE_DIR, { recursive: true });
            const cleanIni = path.join(STATE_DIR, 'php84-clean.ini');
            const filtered = fs.readFileSync(srcIni, 'utf8')
                .split(/\r?\n/)
                .filter((line) =>
                    !line.match(/Herd\\+resources/i) &&
                    !line.match(/auto_prepend_file/i) &&
                    !line.match(/php_redis|php_mongodb|php_herd/i)
                )
                .join('\n');
            fs.writeFileSync(cleanIni, filtered, 'utf8');
            return { php: herdPhp, args: ['-c', cleanIni] };
        }
        return { php: herdPhp, args: [] };
    }
    return { php: 'php', args: [] };
}

export function runPhpInline(code) {
    fs.mkdirSync(STATE_DIR, { recursive: true });
    const scriptPath = path.join(STATE_DIR, 'tmp_helper.php');
    fs.writeFileSync(scriptPath, code, 'utf8');
    const { php, args } = resolvePhp();
    try {
        return execFileSync(php, [...args, scriptPath], {
            cwd: FNS_ROOT,
            encoding: 'utf8',
            stdio: ['ignore', 'pipe', 'pipe'],
        }).trim();
    } finally {
        try { fs.unlinkSync(scriptPath); } catch {}
    }
}

export function loadMeta() {
    return JSON.parse(fs.readFileSync(META_FILE, 'utf8'));
}

export function screenshotPath(projectName, slug) {
    const dir = path.join(SHOTS_DIR, projectName);
    fs.mkdirSync(dir, { recursive: true });
    return path.join(dir, `${slug}.png`);
}
