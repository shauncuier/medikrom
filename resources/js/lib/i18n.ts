import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { Locale, Translations } from '@/types/i18n';

export type Translate = (
    key: string,
    replace?: Record<string, string | number>,
) => string;

const banglaDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

export function toBanglaDigits(value: string | number): string {
    return String(value).replace(/\d/g, (digit) => banglaDigits[Number(digit)]);
}

/** Bangla digits typed on a Bangla keyboard become Latin, e.g. for SMS codes. */
export function toLatinDigits(value: string): string {
    return value.replace(/[০-৯]/g, (digit) =>
        String(banglaDigits.indexOf(digit)),
    );
}

export function translate(
    translations: Translations,
    key: string,
    replace: Record<string, string | number> = {},
): string {
    let node: string | Translations | undefined = translations;

    for (const segment of key.split('.')) {
        node = typeof node === 'object' ? node[segment] : undefined;
    }

    if (typeof node !== 'string') {
        return key;
    }

    return Object.keys(replace)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (text, name) => text.replaceAll(`:${name}`, String(replace[name])),
            node,
        );
}

export function useLocale(): Locale {
    return usePage().props.locale;
}

export function useT(): Translate {
    const { translations } = usePage().props;

    return useCallback(
        (key, replace) => translate(translations, key, replace),
        [translations],
    );
}
