import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

// Phone sign-up → SMS code → signed in (SPEC-identity success criterion 1), in English and
// Bangla. The e2e server uses SMS_DRIVER=outbox, so the code is read from /dev/sms-outbox.

const copy = {
    en: {
        name: 'Name',
        login: 'Mobile number or email',
        password: 'Password',
        confirm: 'Confirm password',
        submit: 'Create account',
        verifyTitle: 'Enter the code',
        code: 'SMS code',
        verify: 'Verify',
        wrongCode: 'That code is not right. Check the SMS and try again.',
        empty: 'No workspace yet',
    },
    bn: {
        name: 'নাম',
        login: 'মোবাইল নম্বর বা ইমেইল',
        password: 'পাসওয়ার্ড',
        confirm: 'পাসওয়ার্ড নিশ্চিত করুন',
        submit: 'অ্যাকাউন্ট তৈরি করুন',
        verifyTitle: 'কোডটি দিন',
        code: 'SMS কোড',
        verify: 'যাচাই করুন',
        wrongCode: 'কোডটি সঠিক নয়। SMS দেখে আবার চেষ্টা করুন।',
        empty: 'এখনো কোনো ওয়ার্কস্পেস নেই',
    },
} as const;

const banglaDigits = '০১২৩৪৫৬৭৮৯';

function toBangla(value: string): string {
    return value.replace(/\d/g, (digit) => banglaDigits[Number(digit)]);
}

async function seriousViolations(page: Page) {
    const { violations } = await new AxeBuilder({ page }).analyze();
    return violations.filter((v) =>
        ['serious', 'critical'].includes(v.impact ?? ''),
    );
}

async function pageWidth(page: Page) {
    return page.evaluate(() => document.documentElement.scrollWidth);
}

async function latestCode(page: Page, phone: string): Promise<string> {
    const response = await page.request.get(
        `/dev/sms-outbox?phone=${encodeURIComponent(phone)}`,
    );
    expect(response.ok()).toBe(true);
    const message = (await response.json()) as { body: string };
    const code = /\d{6}/.exec(message.body)?.[0];
    expect(code).toBeDefined();

    return code as string;
}

const cases = [
    { locale: 'en', phone: '01712000001', typed: '01712000001' },
    // Typed with a Bangla keyboard: digits are converted on the server and in the code boxes.
    { locale: 'bn', phone: '01712000002', typed: toBangla('01712000002') },
] as const;

for (const { locale, phone, typed } of cases) {
    const text = copy[locale];

    test.describe(`phone sign-up in ${locale}`, () => {
        test.use({ viewport: { width: 360, height: 740 } });

        test('signs up, verifies the SMS code and lands signed in', async ({
            page,
        }) => {
            await page.goto('/register');
            if (locale === 'bn') {
                await page.getByRole('button', { name: 'বাংলা' }).first().click();
            }
            await expect(page.locator('html')).toHaveAttribute('lang', locale);
            await expect(page.getByLabel(text.login)).toBeVisible();

            expect(await seriousViolations(page)).toEqual([]);
            expect(await pageWidth(page)).toBeLessThanOrEqual(360);

            await page
                .getByLabel(text.name, { exact: true })
                .fill('Karim Uddin');
            await page.getByLabel(text.login).fill(typed);
            await page
                .getByRole('textbox', { name: text.password, exact: true })
                .fill('secret123');
            await page
                .getByRole('textbox', { name: text.confirm, exact: true })
                .fill('secret123');
            await page.getByRole('button', { name: text.submit }).click();

            await page.waitForURL('**/verify-phone');
            await expect(
                page.getByRole('heading', { name: text.verifyTitle }),
            ).toBeVisible();
            await expect(
                page.getByText(`+880*******${phone.slice(-4)}`),
            ).toBeVisible();

            expect(await seriousViolations(page)).toEqual([]);
            expect(await pageWidth(page)).toBeLessThanOrEqual(360);

            const code = await latestCode(page, phone);
            const wrong = code === '000000' ? '111111' : '000000';

            const input = page.getByLabel(text.code);
            await input.pressSequentially(wrong);
            await page.getByRole('button', { name: text.verify }).click();
            await expect(page.getByText(text.wrongCode)).toBeVisible();
            expect(await seriousViolations(page)).toEqual([]);

            await input.pressSequentially(
                locale === 'bn' ? toBangla(code) : code,
            );
            await page.getByRole('button', { name: text.verify }).click();

            await page.waitForURL('**/dashboard');
            await expect(page.getByText(text.empty)).toBeVisible();
            await expect(page.locator('html')).toHaveAttribute('lang', locale);
            expect(await pageWidth(page)).toBeLessThanOrEqual(360);
        });
    });
}

test('the SMS code goes out in the language of the sign-up', async ({
    page,
}) => {
    const response = await page.request.get(
        '/dev/sms-outbox?phone=01712000002',
    );
    expect(response.ok()).toBe(true);
    expect(((await response.json()) as { locale: string }).locale).toBe('bn');
});

test('signs in with the new phone number', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Mobile number or email').fill('01712000001');
    await page.getByRole('textbox', { name: 'Password' }).fill('secret123');
    await page.getByRole('button', { name: 'Log in' }).click();
    await page.waitForURL('**/dashboard');
    await expect(page.getByText(copy.en.empty)).toBeVisible();
});

test.describe('forgot password and sessions pages', () => {
    test.use({ viewport: { width: 360, height: 740 } });

    test('phone reset form has no serious axe violations or overflow', async ({
        page,
    }) => {
        await page.goto('/forgot-password');
        await page.getByLabel('Mobile number or email').fill('01712000001');
        await page.getByRole('button', { name: 'Continue' }).click();
        await page.waitForURL('**/password/phone/reset');
        await expect(page.getByLabel('SMS code')).toBeVisible();

        expect(await seriousViolations(page)).toEqual([]);
        expect(await pageWidth(page)).toBeLessThanOrEqual(360);
    });

    test('sessions page lists this device', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel('Mobile number or email').fill('01712000001');
        await page.getByRole('textbox', { name: 'Password' }).fill('secret123');
        await page.getByRole('button', { name: 'Log in' }).click();
        await page.waitForURL('**/dashboard');

        await page.goto('/settings/sessions');
        await page.getByRole('textbox', { name: 'Password' }).fill('secret123');
        await page.getByRole('button', { name: 'Confirm password' }).click();
        await page.waitForURL('**/settings/sessions');

        await expect(page.getByText('This device')).toBeVisible();
        expect(await seriousViolations(page)).toEqual([]);
        expect(await pageWidth(page)).toBeLessThanOrEqual(360);
    });
});
