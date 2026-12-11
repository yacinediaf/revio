import type { Locale } from '@/types/i18n';

export type ProgramType = 'stamps';

export type LocalizedText = Record<Locale, string>;

export type ProgramListItem = {
    id: number;
    name: string;
    reward_text: string;
    background_color: string;
    stamps_required: number;
    archived: boolean;
};

export type ProgramDetails = {
    id: number;
    type: ProgramType;
    name: LocalizedText;
    reward_text: LocalizedText;
    background_color: string;
    logo_url: string | null;
    hero_image_url: string | null;
    stamps_required: number;
    stamp_cooldown_minutes: number;
    join_url: string;
    archived: boolean;
};

export type ProgramDefaults = {
    background_color: string;
    stamps_required: number;
    stamp_cooldown_minutes: number;
};

export type BusinessBranding = {
    name: string;
    logo_url: string | null;
};

export type JoinProgramSummary = {
    slug: string;
    business_name: string;
    logo_url: string | null;
    name: string;
    reward_text: string;
    background_color: string;
    stamps_required: number;
};

export type Wallet = 'google' | 'none';

export type JoinedCard = {
    customer_name: string;
    stamps: number;
    progress: string;
    wallet: Wallet;
};

export type CounterEnrollment = {
    id: number;
    program_name: string;
    stamps: number;
    stamps_required: number;
    progress: string;
    reward_ready: boolean;
    archived: boolean;
    next_stamp_at: string | null;
};

export type CounterCustomer = {
    full_name: string;
    phone: string;
    enrollments: CounterEnrollment[];
};
