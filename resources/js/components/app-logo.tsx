import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { useLocale, useT } from '@/lib/i18n';

export default function AppLogo() {
    const { name } = usePage().props;
    const t = useT();
    const locale = useLocale();

    return (
        <>
            <AppLogoIcon size="lg" className="size-8 shrink-0" />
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
