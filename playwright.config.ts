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
