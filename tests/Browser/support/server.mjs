import { execFile, spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { mkdir, mkdtemp, open, rm, writeFile } from 'node:fs/promises';
import { createConnection } from 'node:net';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';
import { startTestSmtp } from '../../Support/smtp.mjs';

const repo = fileURLToPath(new URL('../../../', import.meta.url));
const router = fileURLToPath(new URL('./laravel.php', import.meta.url));
const url = new URL(process.env.BANI_BROWSER_BASE_URL);
const token = process.env.BANI_BROWSER_TOKEN;
if (url.protocol !== 'http:' || url.hostname !== '127.0.0.1' || !url.port || url.href !== `${url.origin}/` || !/^[a-f0-9]{48}$/.test(token)) {
    throw new Error('The browser fixture requires a loopback URL and a token from Playwright.');
}

const occupied = await new Promise(resolve => {
    const socket = createConnection(Number(url.port), url.hostname);
    socket.once('connect', () => { socket.destroy(); resolve(true); });
    socket.once('error', () => resolve(false));
});
if (occupied) throw new Error(`${url.origin} is occupied. Free the port or set BASE_URL to an unused loopback port.`);

const php = process.env.PHP_BIN ?? (process.platform === 'win32' ? 'E:/xampp/php/php.exe' : 'php');
const run = (await mkdtemp(join(tmpdir(), 'bani-browser-'))).replaceAll('\\', '/');
const schema = process.env.BANI_BROWSER_MYSQL_DATABASE;
let smtp;
let child;
try {
    await Promise.all(['app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']
        .map(directory => mkdir(`${run}/storage/${directory}`, { recursive: true })));
    if (!schema) await writeFile(`${run}/fixture.sqlite`, '', { flag: 'wx' });
    const report = process.env.BANI_TEST_SMTP_REPORT ?? join(repo, 'storage/framework/testing/browser-smtp.jsonl');
    smtp = await startTestSmtp('browser-inbox@example.test', report);
    const env = {
        ...process.env, APP_ENV: 'local', APP_URL: url.origin, APP_DEBUG: 'false', APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
        APP_CONFIG_CACHE: `${run}/config.php`, APP_SERVICES_CACHE: `${run}/services.php`, APP_PACKAGES_CACHE: `${run}/packages.php`,
        APP_EVENTS_CACHE: `${run}/events.php`, APP_ROUTES_CACHE: `${run}/routes.php`, APP_MAINTENANCE_DRIVER: 'file',
        BANI_BROWSER_FIXTURE_DIR: run, BANI_BROWSER_SMTP_PORT: String(smtp.port),
        DB_CONNECTION: schema ? 'mysql' : 'sqlite', DB_DATABASE: schema ?? `${run}/fixture.sqlite`, DB_URL: '',
        DB_HOST: '127.0.0.1', DB_PORT: process.env.BANI_BROWSER_MYSQL_PORT ?? '3306',
        DB_USERNAME: process.env.BANI_BROWSER_MYSQL_USER ?? '', DB_PASSWORD: process.env.BANI_BROWSER_MYSQL_PASSWORD ?? '',
        SESSION_DRIVER: 'file', SESSION_COOKIE: `bani_browser_${url.port}`, CACHE_STORE: 'file', FILESYSTEM_DISK: 'local',
        MAIL_MAILER: 'smtp', MAIL_SCHEME: 'smtp', MAIL_HOST: '127.0.0.1', MAIL_PORT: String(smtp.port), MAIL_URL: '(null)',
        MAIL_FROM_ADDRESS: 'browser-inbox@example.test', MAIL_USERNAME: '', MAIL_PASSWORD: '',
        QUEUE_CONNECTION: 'sync', BANI_INQUIRY_MAIL_TO: 'browser-inbox@example.test', BCRYPT_ROUNDS: '4',
    };
    delete env.PHP_CLI_SERVER_WORKERS;
    await promisify(execFile)(php, [router, 'init'], { cwd: repo, env, timeout: 45_000 });
    const log = await open(join(repo, 'storage/framework/testing/browser-server.log'), 'w');
    try {
        child = spawn(php, ['-S', url.host, '-t', 'public', router], { cwd: repo, env, stdio: ['ignore', log.fd, log.fd] });
    } finally {
        await log.close();
    }
    const stop = () => child.kill();
    process.once('SIGINT', stop);
    process.once('SIGTERM', stop);
    const [code] = await once(child, 'exit');
    if (code) process.exitCode = code;
} catch (error) {
    process.exitCode = 1;
    console.error(error.stderr || error.stdout || error.message);
} finally {
    if (child && child.exitCode === null && child.signalCode === null) child.kill();
    if (smtp) await smtp.close();
    await rm(run, { recursive: true, force: true, maxRetries: 4, retryDelay: 100 });
}
