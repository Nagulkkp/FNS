import { spawn } from 'child_process';
import http from 'http';
import path from 'path';
import { BASE_URL, FNS_ROOT, resolvePhp } from './helpers/env.js';

function isServerUp(url) {
    return new Promise((resolve) => {
        const req = http.get(`${url}/up`, { timeout: 1500 }, (res) => {
            res.resume();
            resolve(res.statusCode >= 200 && res.statusCode < 500);
        });
        req.on('error', () => resolve(false));
        req.on('timeout', () => { req.destroy(); resolve(false); });
    });
}

async function waitForServer(url, timeoutMs = 15_000) {
    const start = Date.now();
    while (Date.now() - start < timeoutMs) {
        if (await isServerUp(url)) return true;
        await new Promise((r) => setTimeout(r, 250));
    }
    return false;
}

const extraArgs = process.argv.slice(2);
const parsed = new URL(BASE_URL);
const hostPort = `${parsed.hostname}:${parsed.port || (parsed.protocol === 'https:' ? 443 : 80)}`;
let serverProc = null;

try {
    const alreadyRunning = await isServerUp(BASE_URL);
    if (!alreadyRunning && !process.env.E2E_BASE_URL) {
        const { php, args } = resolvePhp();
        const serverRouter = path.join(
            FNS_ROOT,
            'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
        );
        console.log(`[e2e] Starting temporary PHP server on ${BASE_URL} ...`);
        serverProc = spawn(php, [...args, '-S', hostPort, serverRouter], {
            cwd: path.join(FNS_ROOT, 'public'),
            stdio: 'ignore',
        });
        const ready = await waitForServer(BASE_URL);
        if (!ready) {
            throw new Error(`Temporary PHP server failed to start at ${BASE_URL}`);
        }
    }

    const pwCli = path.join(FNS_ROOT, 'node_modules', '@playwright', 'test', 'cli.js');
    const exitCode = await new Promise((resolve) => {
        const child = spawn(process.execPath, [pwCli, 'test', ...extraArgs], {
            cwd: FNS_ROOT,
            stdio: 'inherit',
            env: { ...process.env, E2E_BASE_URL: BASE_URL },
        });
        child.on('exit', (code) => resolve(code ?? 1));
    });

    console.log('\n[e2e] Screenshots saved under: FNS/tests/e2e/screenshots/{desktop,mobile}/');
    console.log('[e2e] View full HTML report:   npm run test:e2e:report');
    process.exitCode = exitCode;
} finally {
    if (serverProc && !serverProc.killed) {
        serverProc.kill();
    }
}
