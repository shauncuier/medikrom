import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Browser, Page } from '@playwright/test';

// SPEC-chambers-schedules success criteria on a phone (360 px): the demo doctor adds a chamber with
// fees, sets Saturday and Monday evening hours in one go (with the preview line), a second chamber's
// clashing Saturday hours are refused by name, a holiday and a leave are added, and the receptionist
// sees the chamber read-only in Bangla. Axe on every screen, no horizontal scroll.

async function checkPage(page: Page) {
    await expect(page.locator('[data-sonner-toast]')).toHaveCount(0, {
        timeout: 10_000,
    });
    const { violations } = await new AxeBuilder({ page }).analyze();
    expect(
        violations.filter((v) =>
            ['serious', 'critical'].includes(v.impact ?? ''),
        ),
    ).toEqual([]);
    expect(
        await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(360);
}

async function signInToPractice(browser: Browser, email: string) {
    const context = await browser.newContext({
        viewport: { width: 360, height: 740 },
    });
    const page = await context.newPage();
    await page.goto('/login');
    await page.getByLabel('Mobile number or email').fill(email);
    await page.getByRole('textbox', { name: 'Password' }).fill('password');
    await page.getByRole('button', { name: 'Log in' }).click();
    await page.waitForURL('**/dashboard');
    await page.goto('/workspaces');
    await page.getByRole('button', { name: /Dr\. Demo's Practice/ }).click();
    await expect(
        page.getByRole('button', { name: 'Switch workspace' }),
    ).toContainText("Dr. Demo's Practice");

    return page;
}

async function addChamber(page: Page, name: string) {
    await page.goto('/settings/chambers');
    const form = page.getByRole('region', { name: 'New chamber' });
    await form.getByLabel('Chamber name').fill(name);
    await form.getByLabel('Type').selectOption({ label: 'Diagnostic centre' });
    await form.getByLabel('District').selectOption({ label: 'Dhaka' });
    await form.getByLabel('Address').fill('House 16, Road 2, Dhanmondi');
    await form.getByLabel('Phone for serials (optional)').fill('01712 345678');
    await form.getByLabel('Fee (৳)').fill('800');
    await form.getByRole('button', { name: 'Add chamber' }).click();
    await expect(page.getByRole('heading', { name, level: 1 })).toBeVisible();
}

async function addHours(page: Page, days: string[]) {
    for (const day of days) {
        await page.locator('label', { hasText: day }).first().click();
    }

    await page.getByLabel('From', { exact: true }).selectOption('17:00');
    await page.getByLabel('To', { exact: true }).selectOption('21:00');
    await page.getByLabel('Serials', { exact: true }).fill('40');
}

test('a doctor sets up chambers, hours, a holiday and leave', async ({
    browser,
}) => {
    const doctor = await signInToPractice(browser, 'doctor@example.com');

    await doctor.goto('/settings/chambers');
    await expect(doctor.getByText('No chambers yet')).toBeVisible();
    await checkPage(doctor);

    await addChamber(doctor, 'Popular Diagnostic Dhanmondi');
    await checkPage(doctor);

    await addHours(doctor, ['Saturday', 'Monday']);
    await expect(
        doctor.getByText(
            'Saturday, Monday 5:00 PM – 9:00 PM, up to 40 serials',
        ),
    ).toBeVisible();
    await doctor.getByRole('button', { name: 'Add hours' }).click();
    await expect(
        doctor.getByText('Saturday 5:00 PM – 9:00 PM, up to 40 serials', {
            exact: true,
        }),
    ).toBeVisible();
    await expect(
        doctor.getByText('Monday 5:00 PM – 9:00 PM, up to 40 serials', {
            exact: true,
        }),
    ).toBeVisible();

    const nextWeek = new Date(Date.now() + 7 * 86_400_000)
        .toISOString()
        .slice(0, 10);
    await doctor.getByLabel('Date').fill(nextWeek);
    await doctor.getByRole('button', { name: 'Add holiday' }).click();
    await expect(
        doctor.getByRole('button', { name: /Remove holiday on/ }),
    ).toBeVisible();
    await checkPage(doctor);

    // A second chamber cannot take the same Saturday evening.
    await addChamber(doctor, 'Ibn Sina Uttara');
    await addHours(doctor, ['Saturday']);
    await doctor.getByRole('button', { name: 'Add hours' }).click();
    await expect(
        doctor.getByText(
            'Clashes with Popular Diagnostic Dhanmondi, Saturday 5:00 PM – 9:00 PM.',
        ),
    ).toBeVisible();
    await checkPage(doctor);

    await doctor.goto('/settings/chambers');
    await expect(
        doctor.getByText('Sat, Mon · 5:00 PM – 9:00 PM'),
    ).toBeVisible();
    await checkPage(doctor);

    await doctor.goto('/settings/leave');
    const leaveStart = new Date(Date.now() + 14 * 86_400_000)
        .toISOString()
        .slice(0, 10);
    const leaveEnd = new Date(Date.now() + 16 * 86_400_000)
        .toISOString()
        .slice(0, 10);
    await doctor.getByLabel('From', { exact: true }).fill(leaveStart);
    await doctor.getByLabel('To', { exact: true }).fill(leaveEnd);
    await doctor.getByRole('button', { name: 'Add leave' }).click();
    await expect(doctor.getByText('Upcoming')).toBeVisible();
    await checkPage(doctor);

    // The receptionist reads the chambers in Bangla but cannot change them.
    const reception = await signInToPractice(browser, 'reception@example.com');
    await reception.getByRole('button', { name: 'বাংলা' }).first().click();
    await reception.goto('/settings/chambers');
    await expect(reception.locator('html')).toHaveAttribute('lang', 'bn');
    await expect(
        reception.getByText('Popular Diagnostic Dhanmondi'),
    ).toBeVisible();
    await expect(reception.getByRole('region', { name: /নতুন/ })).toHaveCount(0);
    await checkPage(reception);

    // The language is saved on the account; give the shared demo receptionist English back.
    await reception.getByRole('button', { name: 'English' }).first().click();
    await expect(reception.locator('html')).toHaveAttribute('lang', 'en');
});
