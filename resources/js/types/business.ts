import type { Locale } from '@/types/i18n';

export type MembershipRole = 'owner' | 'staff';

export type BusinessSummary = {
    id: number;
    name: string;
    logo_url: string | null;
    role: MembershipRole;
};

export type BusinessDetails = {
    name: string;
    logo_url: string | null;
    default_locale: Locale;
};
