import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useT } from '@/lib/i18n';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, name } = usePage().props;
    const t = useT();

    const linkClass =
        'inline-block rounded-sm border border-border px-5 py-1.5 text-sm leading-normal hover:bg-accent';

    return (
        <>
            <Head title={t('welcome.title')} />
            <div className="flex min-h-screen flex-col items-center justify-center gap-8 bg-background p-6 text-foreground">
                <div className="flex flex-col items-center gap-3 text-center">
                    <AppLogoIcon className="size-12 fill-current" />
                    <h1 className="text-2xl font-semibold">{name}</h1>
                    <p className="text-sm text-muted-foreground">
                        {t('welcome.tagline')}
                    </p>
                </div>
                <nav className="flex items-center gap-4">
                    {auth.user ? (
                        <Link href={dashboard()} className={linkClass}>
                            {t('nav.dashboard')}
                        </Link>
                    ) : (
                        <>
                            <Link href={login()} className={linkClass}>
                                {t('welcome.log_in')}
                            </Link>
                            <Link href={register()} className={linkClass}>
                                {t('welcome.register')}
                            </Link>
                        </>
                    )}
                </nav>
            </div>
        </>
    );
}
