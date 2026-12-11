import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { translate } from '@/lib/i18n';
import type {
    Locale,
    LocaleOption,
    TextDirection,
    TranslationReplacements,
} from '@/types';

export type TranslateFn = (
    key: string,
    replacements?: TranslationReplacements,
) => string;

export type UseTranslationReturn = {
    t: TranslateFn;
    locale: Locale;
    direction: TextDirection;
    locales: LocaleOption[];
};

export function useTranslation(): UseTranslationReturn {
    const { translations, locale, direction, locales } = usePage().props;

    const t: TranslateFn = useCallback(
        (key, replacements) => translate(translations ?? {}, key, replacements),
        [translations],
    );

    return { t, locale, direction, locales };
}
