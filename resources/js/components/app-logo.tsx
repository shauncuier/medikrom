import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { useLocale, useT } from '@/lib/i18n';

export default function AppLogo() {
    const { name } = usePage().props;
    const t = useT();
    const locale = useLocale();

    return (
        <>
            <span className="flex shrink-0 group-data-[collapsible=icon]:hidden">
                <AppLogoIcon size="lg" className="size-8" />
            </span>
            <span className="hidden shrink-0 group-data-[collapsible=icon]:flex">
                <AppLogoIcon size="sm" className="size-4" />
            </span>
            <div className="ml-1 grid flex-1 text-left text-sm leading-tight">
                <span className="truncate font-bold">{t('brand.name')}</span>
                {locale === 'bn' && (
                    <span className="truncate text-xs text-muted-foreground">
                        {name}
                    </span>
                )}
            </div>
        </>
    );
}
