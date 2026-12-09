import { homedir } from 'node:os';
import { join, resolve } from 'node:path';
import { defineConfig, devices } from '@playwright/test';

const port = 8123;
const database = resolve('database/e2e.sqlite');
const herdBin = join(homedir(), 'Library/Application Support/Herd/bin');

// The e2e server always uses the `e2e` connection (fixed to database/e2e.sqlite, no DB_URL),
// never the .env database; `e2e:reset` refuses to wipe anything else.
// APP_ENV=e2e makes Laravel ignore public/hot so the built assets are served.
const env = {
    APP_ENV: 'e2e',
    APP_DEBUG: 'false',
    DB_CONNECTION: 'e2e',
    DB_URL: '',
    // Codes are sent at once and kept in the cache (in the e2e database) for /dev/sms-outbox.
    SMS_DRIVER: 'outbox',
    QUEUE_CONNECTION: 'sync',
    CACHE_STORE: 'database',
    // Settings → Sessions lists rows of the database session driver.
    SESSION_DRIVER: 'database',
    // The suite signs in many times a minute from 127.0.0.1; the per-account lockout still applies.
    SECURITY_LOGIN_ATTEMPTS_PER_MINUTE: '120',
    SECURITY_REGISTER_ATTEMPTS_PER_MINUTE: '120',
    // Doctors and invited assistants each get a sign-up code from 127.0.0.1.
    SECURITY_OTP_SENDS_PER_HOUR_PER_IP: '120',
    SECURITY_REQUIRE_MFA_FOR_STAFF: 'false',
    PATH: `${herdBin}:${process.env.PATH ?? ''}`,
};

export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `touch "${database}" && php artisan e2e:reset && php artisan serve --host=127.0.0.1 --port=${port} --no-reload`,
        url: `http://127.0.0.1:${port}`,
        env,
        reuseExistingServer: false,
        timeout: 120_000,
    },
});
