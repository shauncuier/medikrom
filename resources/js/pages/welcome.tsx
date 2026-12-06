import { Head, Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { toBanglaDigits, useLocale, useT } from '@/lib/i18n';
import { dashboard, home, login, register } from '@/routes';

const benefits = ['serials', 'prescriptions', 'phone'] as const;

export default function Welcome() {
    const { auth, name } = usePage().props;
    const t = useT();
    const locale = useLocale();
    const year = String(new Date().getFullYear());

    return (
        <>
            <Head title={t('welcome.title')} />
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="mx-auto flex w-full max-w-5xl items-center justify-between gap-2 px-4 py-3 sm:px-6">
                    <Link
                        href={home()}
                        className="flex min-h-11 items-center"
                        aria-label={name}
                    >
                        <AppLogo />
                    </Link>
                    <nav className="flex items-center gap-1">
                        <LanguageSwitcher />
                        <Button
                            asChild
                            variant="ghost"
                            className="min-h-11 px-3"
                        >
                            {auth.user ? (
                                <Link href={dashboard()}>
                                    {t('nav.dashboard')}
                                </Link>
                            ) : (
                                <Link href={login()}>
                                    {t('welcome.log_in')}
                                </Link>
                            )}
                        </Button>
                    </nav>
                </header>

                <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-10 px-4 py-10 sm:px-6 sm:py-16">
                    <section className="flex max-w-2xl flex-col gap-4">
                        <h1 className="text-3xl font-semibold sm:text-display">
                            {t('welcome.headline')}
                        </h1>
                        <p className="text-base text-muted-foreground sm:text-lg">
                            {t('welcome.subhead')}
                        </p>
                        {!auth.user && (
                            <div className="mt-2 flex flex-col gap-3 sm:flex-row">
                                <Button asChild size="lg" className="min-h-11">
                                    <Link href={register()}>
                                        {t('welcome.cta_doctor')}
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="min-h-11"
                                >
                                    <Link href={login()}>
                                        {t('welcome.cta_login')}
                                    </Link>
                                </Button>
                            </div>
                        )}
                    </section>

                    <section aria-labelledby="benefits-heading">
                        <h2 id="benefits-heading" className="sr-only">
                            {t('welcome.benefits_heading')}
                        </h2>
                        <ul
                            role="list"
                            className="grid list-none gap-4 sm:grid-cols-3"
                        >
                            {benefits.map((key) => (
                                <li
                                    key={key}
                                    className="flex flex-col gap-2 rounded-lg border border-border bg-card p-5 text-card-foreground"
                                >
                                    <h3 className="text-lg font-semibold">
                                        {t(`welcome.benefits.${key}.title`)}
                                    </h3>
                                    <p className="text-sm text-muted-foreground">
                                        {t(`welcome.benefits.${key}.body`)}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </section>

                    <p className="text-sm text-muted-foreground">
                        {t('welcome.trust')}
                    </p>
                </main>

                <footer className="mx-auto w-full max-w-5xl px-4 py-6 text-sm text-muted-foreground sm:px-6">
                    {t('welcome.footer', {
                        year: locale === 'bn' ? toBanglaDigits(year) : year,
                        name: t('brand.name'),
                    })}
                </footer>
            </div>
        </>
    );
}
