import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useLocale, useT } from '@/lib/i18n';
import { update } from '@/routes/locale';
import type { Locale } from '@/types';

export function LanguageSwitcher() {
    const t = useT();
    const locale = useLocale();
    const target: Locale = locale === 'en' ? 'bn' : 'en';
    const targetName = t(`common.language.${target}`);

    return (
        <Button
            type="button"
            variant="ghost"
            className="min-h-11 min-w-11 px-3"
            lang={target}
            aria-label={t('common.language.switch_to', {
                language: targetName,
            })}
            onClick={() =>
                router.put(
                    update().url,
                    { locale: target },
                    { preserveScroll: true },
                )
            }
        >
            {targetName}
        </Button>
    );
}
