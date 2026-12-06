import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

const loginHeading = {
    en: 'Log in to your account',
    bn: 'আপনার অ্যাকাউন্টে লগ ইন করুন',
};

async function signIn(page: Page, email: string) {
    await page.goto('/login');
    await page.getByLabel('Email address').fill(email);
    await page.getByRole('textbox', { name: 'Password' }).fill('password');
    await page.getByRole('button', { name: 'Log in' }).click();
    await page.waitForURL('**/dashboard');
}

test('home page loads', async ({ page }) => {
    const response = await page.goto('/');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveTitle(/.+/);
});

test('login page switches from English to Bangla', async ({ page }) => {
    await page.goto('/login');
    await expect(
        page.getByRole('heading', { name: loginHeading.en }),
    ).toBeVisible();

    await page.getByRole('button', { name: 'বাংলা' }).click();
    await expect(
        page.getByRole('heading', { name: loginHeading.bn }),
    ).toBeVisible();
});

test('patient without a workspace sees the empty state', async ({ page }) => {
    await signIn(page, 'patient@example.com');
    await expect(page.getByText('No workspace yet')).toBeVisible();
});

test('reception picks Demo Clinic from the picker', async ({ page }) => {
    await signIn(page, 'reception@example.com');
    await page.goto('/workspaces');
    await page.getByRole('button', { name: /Demo Clinic/ }).click();
    await expect(
        page.getByRole('button', { name: 'Switch workspace' }),
    ).toContainText('Demo Clinic');
});

test('switching workspace in one tab does not move another tab', async ({
    context,
}) => {
    const tabA = await context.newPage();
    await signIn(tabA, 'reception@example.com');
    await tabA.goto('/workspaces');
    await tabA.getByRole('button', { name: /Demo Clinic/ }).click();
    const switcherA = tabA.getByRole('button', { name: 'Switch workspace' });
    await expect(switcherA).toContainText('Demo Clinic');

    const tabB = await context.newPage();
    await tabB.goto('/dashboard');
    const switcherB = tabB.getByRole('button', { name: 'Switch workspace' });
    await expect(switcherB).toContainText('Demo Clinic');
    await switcherB.click();
    await tabB.getByRole('menuitem', { name: /Dr\. Demo's Practice/ }).click();
    await expect(switcherB).toContainText("Dr. Demo's Practice");

    // Tab A still shows the clinic, so its next request must say so.
    const request = tabA.waitForRequest(
        (r) =>
            r.url().endsWith('/dashboard') &&
            r.headers()['x-inertia'] === 'true',
    );
    await tabA
        .getByRole('link', { name: 'Dashboard', exact: true })
        .first()
        .click();
    expect((await request).headers()['x-tenant']).toMatch(/^org:/);
    await expect(switcherA).toContainText('Demo Clinic');
});

test('axe finds no serious violations on login and dashboard', async ({
    page,
}) => {
    const scan = async () => {
        const { violations } = await new AxeBuilder({ page }).analyze();
        return violations.filter((v) =>
            ['serious', 'critical'].includes(v.impact ?? ''),
        );
    };

    await page.goto('/login');
    await expect(
        page.getByRole('heading', { name: loginHeading.en }),
    ).toBeVisible();
    expect(await scan()).toEqual([]);

    await signIn(page, 'patient@example.com');
    await expect(page.getByText('No workspace yet')).toBeVisible();
    expect(await scan()).toEqual([]);
});

test.describe('360 px viewport', () => {
    test.use({ viewport: { width: 360, height: 740 } });

    test('login and dashboard do not overflow horizontally', async ({
        page,
    }) => {
        const width = () =>
            page.evaluate(() => document.documentElement.scrollWidth);

        await page.goto('/login');
        expect(await width()).toBeLessThanOrEqual(360);

        await signIn(page, 'patient@example.com');
        expect(await width()).toBeLessThanOrEqual(360);
    });
});
