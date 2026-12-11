import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import { update } from '@/routes/locale';
import type { Locale } from '@/types';

export function useLocaleSwitch(): (locale: Locale) => void {
    return useCallback((locale: Locale) => {
        router.put(update.url(), { locale }, { preserveScroll: true });
    }, []);
}
