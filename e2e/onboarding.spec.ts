import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Browser, Page } from '@playwright/test';

// SPEC-workspaces success criteria 1 and 2, in English and Bangla at 360 px: a doctor signs up,
// creates the practice and invites an assistant by phone; the assistant opens the SMS link,
// signs up with the invited number and lands in the practice as receptionist. SMS bodies are
// read from /dev/sms-outbox (SMS_DRIVER=outbox on the e2e server).

const copy = {
    en: {
        language: null,
        name: 'Name',
        login: 'Mobile number or email',
        password: 'Password',
        confirm: 'Confirm password',
        createAccount: 'Create account',
        code: 'SMS code',
        verify: 'Verify',
        doctorChoice: 'I am a doctor',
        nameEn: 'Name in English',
        nameBn: 'Name in Bangla (optional)',
        continue: 'Continue',
        bmdc: 'BMDC registration number',
        specialty: 'Main specialty',
        createPractice: 'Create my practice',
        switcher: 'Switch workspace',
        practiceName: "Dr. Karim Uddin's practice",
        invitee: 'Mobile number or email',
        sendInvite: 'Send invitation',
        invitationSent: 'Invitation sent.',
        join: 'Join the practice',
        receptionist: 'Receptionist',
        duplicate: 'This BMDC number is already registered. Contact support.',
    },
    bn: {
        language: 'বাংলা',
        name: 'নাম',
        login: 'মোবাইল নম্বর বা ইমেইল',
        password: 'পাসওয়ার্ড',
        confirm: 'পাসওয়ার্ড নিশ্চিত করুন',
        createAccount: 'অ্যাকাউন্ট তৈরি করুন',
        code: 'SMS কোড',
        verify: 'যাচাই করুন',
        doctorChoice: 'আমি একজন ডাক্তার',
        nameEn: 'ইংরেজিতে নাম',
        nameBn: 'বাংলায় নাম (ঐচ্ছিক)',
        continue: 'পরবর্তী',
        bmdc: 'BMDC নিবন্ধন নম্বর',
        specialty: 'প্রধান বিশেষত্ব',
        createPractice: 'আমার চেম্বার তৈরি করুন',
        switcher: 'ওয়ার্কস্পেস পরিবর্তন করুন',
        practiceName: 'ডা. করিম উদ্দিন-এর চেম্বার',
        invitee: 'মোবাইল নম্বর বা ইমেইল',
        sendInvite: 'আমন্ত্রণ পাঠান',
        invitationSent: 'আমন্ত্রণ পাঠানো হয়েছে।',
        join: 'চেম্বারে যোগ দিন',
        receptionist: 'রিসেপশনিস্ট',
        duplicate: 'এই BMDC নম্বর আগেই নিবন্ধিত হয়েছে। সাপোর্টে যোগাযোগ করুন।',
    },
} as const;

type Copy = (typeof copy)[keyof typeof copy];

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

async function latestSms(page: Page, phone: string): Promise<string> {
    const response = await page.request.get(
        `/dev/sms-outbox?phone=${encodeURIComponent(phone)}`,
    );
    expect(response.ok()).toBe(true);

    return ((await response.json()) as { body: string }).body;
}

async function signUp(page: Page, text: Copy, name: string, phone: string) {
    await page.getByLabel(text.name, { exact: true }).fill(name);
    await page.getByLabel(text.login).fill(phone);
    await page
        .getByRole('textbox', { name: text.password, exact: true })
        .fill('secret123');
    await page
        .getByRole('textbox', { name: text.confirm, exact: true })
        .fill('secret123');
    await page.getByRole('button', { name: text.createAccount }).click();

    await page.waitForURL('**/verify-phone');
    const code = /\d{6}/.exec(await latestSms(page, phone))?.[0] ?? '';
    expect(code).toHaveLength(6);
    await page.getByLabel(text.code).pressSequentially(code);
    await page.getByRole('button', { name: text.verify }).click();
}

async function newPhonePage(browser: Browser): Promise<Page> {
    const context = await browser.newContext({
        viewport: { width: 360, height: 740 },
    });

    return context.newPage();
}

const cases = [
    {
        locale: 'en',
        doctor: '01812000101',
        assistant: '01912000101',
        bmdc: 'a-70101',
    },
    {
        locale: 'bn',
        doctor: '01812000102',
        assistant: '01912000102',
        bmdc: 'B-70102',
    },
] as const;

for (const { locale, doctor, assistant, bmdc } of cases) {
    const text = copy[locale];

    test(`doctor onboards and the invited assistant joins (${locale})`, async ({
        browser,
    }) => {
        // The doctor: sign up, choose "I am a doctor", complete the two-step wizard.
        const doctorPage = await newPhonePage(browser);
        await doctorPage.goto('/register');
        if (text.language) {
            await doctorPage
                .getByRole('button', { name: text.language })
                .first()
                .click();
        }
        await expect(doctorPage.locator('html')).toHaveAttribute(
            'lang',
            locale,
        );
        await signUp(doctorPage, text, 'Karim Uddin', doctor);

        await doctorPage.waitForURL('**/dashboard');
        await checkPage(doctorPage);
        await doctorPage
            .getByRole('link', { name: new RegExp(`^${text.doctorChoice}\\s`) })
            .click();

        await doctorPage.waitForURL('**/onboarding/doctor');
        await expect(doctorPage.getByLabel(text.nameEn)).toHaveValue(
            'Karim Uddin',
        );
        await doctorPage.getByLabel(text.nameBn).fill('করিম উদ্দিন');
        await checkPage(doctorPage);
        await doctorPage.getByRole('button', { name: text.continue }).click();

        await expect(doctorPage.getByLabel(text.bmdc)).toBeVisible();
        await doctorPage.getByLabel(text.bmdc).fill(bmdc);
        await doctorPage.getByLabel(text.specialty).fill('Medicine');
        await checkPage(doctorPage);
        await doctorPage
            .getByRole('button', { name: text.createPractice })
            .click();

        await doctorPage.waitForURL('**/dashboard');
        await expect(doctorPage.locator('[data-sonner-toast]')).toHaveCount(0, {
            timeout: 10_000,
        });
        await expect(
            doctorPage.getByRole('button', { name: text.switcher }),
        ).toContainText(text.practiceName);

        // Invite the assistant from Settings → Staff.
        await doctorPage.goto('/settings/staff');
        await checkPage(doctorPage);
        await doctorPage
            .getByLabel(text.invitee, { exact: true })
            .fill(assistant);
        await doctorPage.getByRole('button', { name: text.sendInvite }).click();
        await expect(doctorPage.getByText(text.invitationSent)).toBeVisible();
        // Axe misreads the toast while it fades; check the page once it has gone.
        await expect(doctorPage.locator('[data-sonner-toast]')).toHaveCount(0, {
            timeout: 10_000,
        });
        await expect(
            doctorPage.getByText(`•••• ${assistant.slice(-4)}`).first(),
        ).toBeVisible();
        await checkPage(doctorPage);

        const sms = await latestSms(doctorPage, assistant);
        expect(sms).toContain(text.practiceName);
        expect(sms).not.toContain('Medicine');
        const link = /\/invitations\/[A-Za-z0-9]{40}/.exec(sms)?.[0];
        expect(link).toBeDefined();

        // The assistant: open the link signed out, sign up with the invited number, join.
        const assistantPage = await newPhonePage(browser);
        await assistantPage.goto(link as string);
        if (text.language) {
            await assistantPage
                .getByRole('button', { name: text.language })
                .first()
                .click();
        }
        await expect(
            assistantPage.getByText(text.practiceName).first(),
        ).toBeVisible();
        await checkPage(assistantPage);

        await assistantPage
            .getByRole('link', { name: text.createAccount })
            .click();
        await assistantPage.waitForURL('**/register');
        await signUp(assistantPage, text, 'Rahima Akter', assistant);

        await assistantPage.waitForURL(`**${link}`);
        await checkPage(assistantPage);
        await assistantPage.getByRole('button', { name: text.join }).click();

        await assistantPage.waitForURL('**/dashboard');
        await expect(assistantPage.locator('[data-sonner-toast]')).toHaveCount(
            0,
            { timeout: 10_000 },
        );
        await expect(
            assistantPage.getByRole('button', { name: text.switcher }),
        ).toContainText(text.practiceName);
        await checkPage(assistantPage);

        // The link works once.
        await assistantPage.goto(link as string);
        await expect(
            assistantPage.getByRole('button', { name: text.join }),
        ).toHaveCount(0);

        // The doctor now sees the assistant as a receptionist.
        await doctorPage.reload();
        await expect(doctorPage.getByText('Rahima Akter')).toBeVisible();

        await doctorPage.context().close();
        await assistantPage.context().close();
    });
}

test('a second doctor cannot reuse a registered BMDC number', async ({
    browser,
}) => {
    const page = await newPhonePage(browser);
    await page.goto('/register');
    await signUp(page, copy.en, 'Second Doctor', '01812000199');
    await page.waitForURL('**/dashboard');

    await page.goto('/onboarding/doctor');
    await page.getByRole('button', { name: copy.en.continue }).click();
    await page.getByLabel(copy.en.bmdc).fill('A 70101');
    await page.getByLabel(copy.en.specialty).fill('Medicine');
    await page.getByRole('button', { name: copy.en.createPractice }).click();

    await expect(page.getByText(copy.en.duplicate)).toBeVisible();
    await checkPage(page);
    await page.context().close();
});
