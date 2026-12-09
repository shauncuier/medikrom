import { Form, Head } from '@inertiajs/react';
import { Monitor, Smartphone } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useLocale, useT } from '@/lib/i18n';
import type { Translate } from '@/lib/i18n';
import { destroy, destroyOthers, index } from '@/routes/sessions';

type Session = {
    id: string;
    browser: string | null;
    platform: string | null;
    mobile: boolean;
    last_active_at: string;
    current: boolean;
};

type Props = {
    sessions: Session[];
    tracked: boolean;
};

function deviceName(session: Session, t: Translate): string {
    if (session.browser && session.platform) {
        return t('settings.sessions.device', {
            browser: session.browser,
            platform: session.platform,
        });
    }

    return (
        session.browser ??
        session.platform ??
        t('settings.sessions.unknown_device')
    );
}

/** "5 minutes ago" / "৫ মিনিট আগে", rounded to the largest whole unit. */
function relativeTime(iso: string, locale: string): string {
    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const format = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return format.format(Math.round(seconds / size), unit);
        }
    }

    return format.format(0, 'minute');
}

export default function Sessions({ sessions, tracked }: Props) {
    const t = useT();
    const locale = useLocale();
    const others = sessions.filter((session) => !session.current);

    return (
        <>
            <Head title={t('settings.sessions.title')} />

            <h1 className="sr-only">{t('settings.sessions.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.sessions.heading')}
                    description={t('settings.sessions.description')}
                />

                {!tracked && (
                    <p className="text-sm text-muted-foreground">
                        {t('settings.sessions.not_tracked')}
                    </p>
                )}

                <ul className="divide-y rounded-lg border">
                    {sessions.map((session) => {
                        const name = deviceName(session, t);
                        const Icon = session.mobile ? Smartphone : Monitor;

                        return (
                            <li
                                key={session.id}
                                className="flex flex-wrap items-center gap-3 p-4"
                            >
                                <Icon
                                    className="size-5 shrink-0 text-muted-foreground"
                                    aria-hidden
                                />
                                <div className="min-w-0 flex-1">
                                    <p className="flex flex-wrap items-center gap-2 text-sm font-medium">
                                        <span dir="ltr">{name}</span>
                                        {session.current && (
                                            <Badge variant="success">
                                                {t(
                                                    'settings.sessions.this_device',
                                                )}
                                            </Badge>
                                        )}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {t('settings.sessions.last_active', {
                                            time: relativeTime(
                                                session.last_active_at,
                                                locale,
                                            ),
                                        })}
                                    </p>
                                </div>
                                {!session.current && (
                                    <Form
                                        {...destroy.form(session.id)}
                                        options={{ preserveScroll: true }}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                className="min-h-11"
                                                disabled={processing}
                                                aria-label={t(
                                                    'settings.sessions.revoke_label',
                                                    { device: name },
                                                )}
                                            >
                                                {t('settings.sessions.revoke')}
                                            </Button>
                                        )}
                                    </Form>
                                )}
                            </li>
                        );
                    })}
                </ul>

                {others.length > 0 ? (
                    <Form
                        {...destroyOthers.form()}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="destructive"
                                className="min-h-11"
                                disabled={processing}
                            >
                                {t('settings.sessions.revoke_others')}
                            </Button>
                        )}
                    </Form>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('settings.sessions.no_others')}
                    </p>
                )}
            </div>
        </>
    );
}

Sessions.layout = {
    breadcrumbs: [
        {
            title: 'settings.sessions.title',
            href: index(),
        },
    ],
};
