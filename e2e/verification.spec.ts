import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Browser, Page } from '@playwright/test';

// SPEC-doctor-profile success criteria 1 and 2 on a phone in Bangla: a new doctor uploads the BMDC
// certificate and both NID sides, sends them for review and sees "Under review"; a super admin
// (demo account) approves; the doctor sees "Verified" with their BMDC number. Axe on every screen,
// no horizontal scroll at 360 px.

const doctorPhone = '01812000301';
const bmdc = 'A-70301';

// A 2×2 PNG: small, decodable by GD, re-encoded by the server like any photo.
const png = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAEElEQVR4nGM4YWMDRAwQCgAlPgUBdJmUYAAAAABJRU5ErkJggg==',
    'base64',
);

async function checkPage(page: Page) {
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

async function waitForToastsToGo(page: Page) {
    // Axe misreads a toast while it fades; check the page once it has gone.
    await expect(page.locator('[data-sonner-toast]')).toHaveCount(0, {
        timeout: 10_000,
    });
}

async function newPhonePage(browser: Browser): Promise<Page> {
    const context = await browser.newContext({
        viewport: { width: 360, height: 740 },
    });

    return context.newPage();
}

async function signUpDoctorInBangla(page: Page) {
    await page.goto('/register');
    await page.getByRole('button', { name: 'বাংলা' }).first().click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'bn');

    await page.getByLabel('নাম', { exact: true }).fill('Karim Uddin');
    await page.getByLabel('মোবাইল নম্বর বা ইমেইল').fill(doctorPhone);
    await page
        .getByRole('textbox', { name: 'পাসওয়ার্ড', exact: true })
        .fill('secret123');
    await page
        .getByRole('textbox', { name: 'পাসওয়ার্ড নিশ্চিত করুন', exact: true })
        .fill('secret123');
    await page.getByRole('button', { name: 'অ্যাকাউন্ট তৈরি করুন' }).click();

    await page.waitForURL('**/verify-phone');
    const response = await page.request.get(
        `/dev/sms-outbox?phone=${encodeURIComponent(doctorPhone)}`,
    );
    const code =
        /\d{6}/.exec(((await response.json()) as { body: string }).body)?.[0] ??
        '';
    await page.getByLabel('SMS কোড').pressSequentially(code);
    await page.getByRole('button', { name: 'যাচাই করুন' }).click();

    await page.waitForURL('**/dashboard');
    await page.getByRole('link', { name: /^আমি একজন ডাক্তার\s/ }).click();
    await page.waitForURL('**/onboarding/doctor');
    await page.getByRole('button', { name: 'পরবর্তী' }).click();
    await page.getByLabel('BMDC নিবন্ধন নম্বর').fill(bmdc);
    await page.getByLabel('প্রধান বিশেষত্ব').fill('Medicine');
    await page.getByRole('button', { name: 'আমার চেম্বার তৈরি করুন' }).click();
    await page.waitForURL('**/dashboard');
    await waitForToastsToGo(page);
}

test('a doctor sends documents from a phone in Bangla and an admin verifies them', async ({
    browser,
}) => {
    const doctor = await newPhonePage(browser);
    await signUpDoctorInBangla(doctor);

    await doctor.goto('/settings/verification');
    await expect(doctor.getByText('জমা দেওয়া হয়নি')).toBeVisible();
    await expect(
        doctor.getByRole('button', { name: 'যাচাইয়ের জন্য পাঠান' }),
    ).toBeDisabled();
    await checkPage(doctor);

    for (const slot of ['bmdc_certificate', 'nid_front', 'nid_back']) {
        await doctor.getByTestId(`${slot}-file`).setInputFiles({
            name: `${slot}.png`,
            mimeType: 'image/png',
            buffer: png,
        });
        await expect(
            doctor
                .getByRole('region', { name: new RegExp(slotTitle(slot)) })
                .getByText('আপলোড হয়েছে'),
        ).toBeVisible();
    }

    await checkPage(doctor);
    await doctor.getByRole('button', { name: 'যাচাইয়ের জন্য পাঠান' }).click();
    await expect(doctor.getByText('যাচাই চলছে', { exact: true })).toBeVisible();
    await expect(doctor.getByRole('button', { name: 'ছবি তুলুন' })).toHaveCount(
        0,
    );
    await waitForToastsToGo(doctor);
    await checkPage(doctor);

    // The super admin reviews in English on a phone.
    const admin = await newPhonePage(browser);
    await admin.goto('/login');
    await admin
        .getByLabel('Mobile number or email')
        .fill('superadmin@example.com');
    await admin.getByRole('textbox', { name: 'Password' }).fill('password');
    await admin.getByRole('button', { name: 'Log in' }).click();
    await admin.waitForURL('**/dashboard');

    await admin.goto('/admin/verifications');
    await expect(admin.getByText('Karim Uddin')).toBeVisible();
    await checkPage(admin);
    await admin.getByRole('link', { name: 'Review' }).click();
    await expect(admin.getByText(bmdc)).toBeVisible();
    await expect(
        admin.getByRole('link', { name: /Open BMDC registration certificate/ }),
    ).toBeVisible();
    await checkPage(admin);
    await admin.getByRole('button', { name: 'Approve' }).click();
    await admin.waitForURL('**/admin/verifications');
    await expect(admin.getByText('Nothing to review')).toBeVisible();

    // The doctor sees "Verified" with the number.
    await doctor.reload();
    await expect(
        doctor.getByText('যাচাই করা হয়েছে', { exact: true }),
    ).toBeVisible();
    await expect(doctor.getByText(bmdc)).toBeVisible();
    await checkPage(doctor);

    await doctor.context().close();
    await admin.context().close();
});

function slotTitle(slot: string): string {
    return {
        bmdc_certificate: 'বিএমডিসি রেজিস্ট্রেশন সার্টিফিকেট',
        nid_front: 'এনআইডির সামনের দিক',
        nid_back: 'এনআইডির পেছনের দিক',
    }[slot] as string;
}
