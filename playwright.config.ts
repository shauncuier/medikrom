import { homedir } from 'node:os';
import { join, resolve } from 'node:path';
import { defineConfig, devices } from '@playwright/test';

const port = 8123;
const database = resolve('database/e2e.sqlite');
const herdBin = join(homedir(), 'Library/Application Support/Herd/bin');

// The e2e server always uses its own sqlite file, never the .env database.
// APP_ENV=e2e makes Laravel ignore public/hot so the built assets are served.
const env = {
    APP_ENV: 'e2e',
    APP_DEBUG: 'false',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: database,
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
        command: `touch "${database}" && php artisan migrate:fresh --seed --force && php artisan serve --host=127.0.0.1 --port=${port} --no-reload`,
        url: `http://127.0.0.1:${port}`,
        env,
        reuseExistingServer: false,
        timeout: 120_000,
    },
});
