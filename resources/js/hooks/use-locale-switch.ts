import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import { update } from '@/routes/locale';
import type { Locale } from '@/types';

export function useLocaleSwitch(): (locale: Locale) => void {
    return useCallback((locale: Locale) => {
        // Prefetched pages were rendered in the previous locale, so they must
        // not be served after the switch. Flush again once it succeeds, in case
        // a hover prefetched a page while the switch was in flight...
        router.flushAll();

        router.put(
            update.url(),
            { locale },
            {
                preserveScroll: true,
                onSuccess: () => router.flushAll(),
            },
        );
    }, []);
}
