import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useT } from '@/lib/i18n';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { index as chambersIndex } from '@/routes/chambers';
import { edit as editDoctorProfile } from '@/routes/doctor-profile';
import { show as showVerification } from '@/routes/doctor-verification';
import { index as leaveIndex } from '@/routes/leave';
import { edit as editPractice } from '@/routes/practice';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as sessionsIndex } from '@/routes/sessions';
import { index as staffIndex } from '@/routes/staff';
import type { NavItem } from '@/types';

const accountNavItems: NavItem[] = [
    {
        title: 'settings.profile.heading',
        href: edit(),
        icon: null,
    },
    {
        title: 'settings.security.title',
        href: editSecurity(),
        icon: null,
    },
    {
        title: 'settings.sessions.title',
        href: sessionsIndex(),
        icon: null,
    },
    {
        title: 'settings.appearance.title',
        href: editAppearance(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const t = useT();
    const { workspace, permissions, isPracticeDoctor } = usePage().props;
    const inPractice = workspace?.type === 'practice';
    const sidebarNavItems: NavItem[] = [
        ...accountNavItems,
        ...(inPractice && isPracticeDoctor
            ? [
                  {
                      title: 'doctor_profile.title',
                      href: editDoctorProfile(),
                      icon: null,
                  },
                  {
                      title: 'verification.title',
                      href: showVerification(),
                      icon: null,
                  },
              ]
            : []),
        ...(inPractice && permissions.includes('chamber:read')
            ? [
                  {
                      title: 'chambers.title',
                      href: chambersIndex(),
                      icon: null,
                  },
                  { title: 'leave.title', href: leaveIndex(), icon: null },
              ]
            : []),
        ...(inPractice
            ? [{ title: 'practice.title', href: editPractice(), icon: null }]
            : []),
        ...(inPractice && permissions.includes('member:manage')
            ? [{ title: 'staff.title', href: staffIndex(), icon: null }]
            : []),
    ];

    return (
        <div className="px-4 py-6">
            <Heading
                title={t('settings.title')}
                description={t('settings.description')}
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label={t('settings.title')}
                    >
                        {sidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {t(item.title)}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
