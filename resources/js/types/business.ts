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

export type StaffMember = {
    id: number;
    name: string;
    email: string;
    joined_at: string | null;
};

export type PendingInvitation = {
    id: number;
    email: string;
    expires_at: string;
};

export type InvitationDetails = {
    token: string;
    business_name: string;
    email: string;
};
