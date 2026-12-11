import type { Auth } from '@/types/auth';
import type { BusinessSummary } from '@/types/business';
import type {
    Locale,
    LocaleOption,
    TextDirection,
    Translations,
} from '@/types/i18n';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            currentBusiness: BusinessSummary | null;
            businesses: BusinessSummary[];
            locale: Locale;
            direction: TextDirection;
            locales: LocaleOption[];
            translations: Translations;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
