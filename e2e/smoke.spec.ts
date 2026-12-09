import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

const loginHeading = {
    en: 'Log in to your account',
    bn: 'আপনার অ্যাকাউন্টে লগ ইন করুন',
};

async function signIn(page: Page, email: string) {
    await page.goto('/login');
    await page.getByLabel('Mobile number or email').fill(email);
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

    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.getByRole('link', { name: 'Medikrom' })).toBeVisible();

    await page.getByRole('button', { name: 'বাংলা' }).first().click();
    await expect(
        page.getByRole('heading', { name: loginHeading.bn }),
    ).toBeVisible();
    await expect(page.locator('html')).toHaveAttribute('lang', 'bn');
    await expect(page.getByRole('link', { name: 'মেডিক্রম' })).toBeVisible();
});

test('bangla text-sm uses the taller line-height', async ({ page }) => {
    await page.goto('/login');
    await page.getByRole('button', { name: 'বাংলা' }).first().click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'bn');

    // 14 px text at line-height 1.65 (DESIGN-SYSTEM §3), not Tailwind's 20 px.
    const lineHeight = await page
        .locator('p.text-sm')
        .first()
        .evaluate((el) => getComputedStyle(el).lineHeight);
    expect(parseFloat(lineHeight)).toBeCloseTo(14 * 1.65, 1);
});

test('text inputs are at least 16 px at tablet width and up', async ({
    page,
}) => {
    await page.setViewportSize({ width: 820, height: 1180 });
    await page.goto('/login');
    const fontSize = await page
        .getByLabel('Mobile number or email')
        .evaluate((el) => getComputedStyle(el).fontSize);
    expect(parseFloat(fontSize)).toBeGreaterThanOrEqual(16);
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

test.describe('welcome page', () => {
    const copy = {
        en: { headline: 'Your chamber, in order.', cta: 'Start free' },
        bn: { headline: 'আপনার চেম্বার, সুশৃঙ্খলভাবে।', cta: 'বিনামূল্যে শুরু করুন' },
    };

    async function openWelcome(page: Page, locale: 'en' | 'bn') {
        await page.goto('/');
        if (locale === 'bn') {
            await page.getByRole('button', { name: 'বাংলা' }).first().click();
        }
        await expect(
            page.getByRole('heading', {
                level: 1,
                name: copy[locale].headline,
            }),
        ).toBeVisible();
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
    }

    for (const locale of ['en', 'bn'] as const) {
        test(`welcome renders in ${locale} without serious axe violations`, async ({
            page,
        }) => {
            await openWelcome(page, locale);
            const { violations } = await new AxeBuilder({ page }).analyze();
            expect(
                violations.filter((v) =>
                    ['serious', 'critical'].includes(v.impact ?? ''),
                ),
            ).toEqual([]);
        });
    }

    test('start free goes to register', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('link', { name: copy.en.cta }).click();
        await expect(page).toHaveURL(/\/register$/);
    });

    test.describe('360 px', () => {
        test.use({ viewport: { width: 360, height: 740 } });

        for (const locale of ['en', 'bn'] as const) {
            test(`does not overflow in ${locale}`, async ({ page }) => {
                await openWelcome(page, locale);
                expect(
                    await page.evaluate(
                        () => document.documentElement.scrollWidth,
                    ),
                ).toBeLessThanOrEqual(360);
            });
        }
    });
});

test.describe('component sheet', () => {
    async function openSheet(page: Page, locale: 'en' | 'bn', dark: boolean) {
        await page.goto('/dev/components');
        if (locale === 'bn') {
            await page.getByRole('button', { name: 'বাংলা' }).first().click();
            // The switch is a PUT plus reload: do not act on the English page.
            await expect(
                page.getByRole('heading', { level: 1, name: 'কম্পোনেন্ট শিট' }),
            ).toBeVisible();
        }
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        const labels = {
            en: { group: 'Appearance', light: 'Light', dark: 'Dark' },
            bn: { group: 'থিম', light: 'হালকা', dark: 'গাঢ়' },
        }[locale];
        await page
            .getByRole('group', { name: labels.group })
            .getByRole('button', {
                name: dark ? labels.dark : labels.light,
                exact: true,
            })
            .click();
    }

    for (const locale of ['en', 'bn'] as const) {
        for (const dark of [false, true]) {
            test(`sheet has no serious axe violations in ${locale} ${dark ? 'dark' : 'light'}`, async ({
                page,
            }) => {
                await openSheet(page, locale, dark);
                // In dark mode axe misreads oklch text colours (e.g. info text as #5794d2 where
                // the browser paints #6da9e7), so primary fills and badges are excluded there only;
                // those pairs are covered by scripts/check-contrast.mjs.
                const axe = new AxeBuilder({ page });
                if (dark) {
                    axe.exclude('.bg-primary').exclude('[data-slot="badge"]');
                }
                const { violations } = await axe.analyze();
                expect(
                    violations.filter((v) =>
                        ['serious', 'critical'].includes(v.impact ?? ''),
                    ),
                ).toEqual([]);
            });
        }
    }

    test.describe('360 px', () => {
        test.use({ viewport: { width: 360, height: 740 } });

        for (const locale of ['en', 'bn'] as const) {
            test(`sheet does not overflow in ${locale}`, async ({ page }) => {
                await openSheet(page, locale, false);
                expect(
                    await page.evaluate(
                        () => document.documentElement.scrollWidth,
                    ),
                ).toBeLessThanOrEqual(360);
            });
        }
    });
});

test.describe('notifications inbox', () => {
    const invitation = "Invitation to Dr. Demo's Practice";

    async function seriousViolations(page: Page) {
        const { violations } = await new AxeBuilder({ page }).analyze();
        return violations.filter((v) =>
            ['serious', 'critical'].includes(v.impact ?? ''),
        );
    }

    test('bell shows the unread count and opens the inbox', async ({
        page,
    }) => {
        await signIn(page, 'admin@example.com');
        const bell = page.getByRole('link', {
            name: 'Notifications, 1 unread',
        });
        await expect(bell).toBeVisible();
        await expect(page.getByTestId('notification-count')).toHaveText('1');

        await bell.click();
        await expect(
            page.getByRole('heading', { name: 'Notifications' }),
        ).toBeVisible();
        await expect(page.getByText(invitation)).toBeVisible();
        await expect(page.getByText('New', { exact: true })).toBeVisible();
        expect(await seriousViolations(page)).toEqual([]);
    });

    test.describe('360 px', () => {
        test.use({ viewport: { width: 360, height: 740 } });

        test('inbox does not overflow', async ({ page }) => {
            await signIn(page, 'admin@example.com');
            await page.goto('/notifications');
            await expect(page.getByText(invitation)).toBeVisible();
            expect(
                await page.evaluate(() => document.documentElement.scrollWidth),
            ).toBeLessThanOrEqual(360);
        });
    });

    test('mark all as read clears the bell count', async ({ page }) => {
        await signIn(page, 'admin@example.com');
        await page.goto('/notifications');
        await page.getByRole('button', { name: 'Mark all as read' }).click();

        await expect(
            page.getByRole('link', { name: 'Notifications', exact: true }),
        ).toBeVisible();
        await expect(page.getByTestId('notification-count')).toHaveCount(0);
        await expect(page.getByText(invitation)).toBeVisible();
    });

    test('a user with no notifications sees the empty state', async ({
        page,
    }) => {
        await signIn(page, 'patient@example.com');
        await page.goto('/notifications');
        await expect(page.getByText('No notifications yet')).toBeVisible();
        expect(await seriousViolations(page)).toEqual([]);
    });

    // Last: switching language is saved on the admin's account.
    test('inbox renders in Bangla without serious axe violations or overflow', async ({
        page,
    }) => {
        await page.setViewportSize({ width: 360, height: 740 });
        await signIn(page, 'admin@example.com');
        await page.goto('/notifications');
        await page.getByRole('button', { name: 'বাংলা' }).first().click();

        await expect(
            page.getByRole('heading', { name: 'নোটিফিকেশন' }),
        ).toBeVisible();
        await expect(page.locator('html')).toHaveAttribute('lang', 'bn');
        await expect(
            page.getByText("Dr. Demo's Practice-এ আমন্ত্রণ"),
        ).toBeVisible();
        expect(await seriousViolations(page)).toEqual([]);
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth),
        ).toBeLessThanOrEqual(360);
    });
});
