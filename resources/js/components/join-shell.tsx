import type { ReactNode } from 'react';
import LanguageSwitcher from '@/components/language-switcher';
import { useTranslation } from '@/hooks/use-translation';
import type { JoinProgramSummary } from '@/types';

type Props = {
    program: JoinProgramSummary;
    children: ReactNode;
};

/**
 * The public frame of every join page: the business and program branding, with a language switcher.
 */
export default function JoinShell({ program, children }: Props) {
    const { t } = useTranslation();

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <LanguageSwitcher className="absolute end-4 top-4" />
            <div className="w-full max-w-sm space-y-8">
                <div
                    className="flex flex-col items-center gap-3 rounded-2xl p-6 text-center text-white shadow-lg"
                    style={{ backgroundColor: program.background_color }}
                >
                    {program.logo_url ? (
                        <img
                            src={program.logo_url}
                            alt=""
                            className="size-16 rounded-full bg-white object-contain"
                        />
                    ) : (
                        <div className="size-16 rounded-full bg-white/30" />
                    )}
                    <p className="text-sm font-medium opacity-90">
                        {program.business_name}
                    </p>
                    <h1 className="text-2xl leading-tight font-semibold break-words">
                        {program.name}
                    </h1>
                    <p className="text-sm opacity-90">
                        {t('Collect :count stamps and get: :reward', {
                            count: program.stamps_required,
                            reward: program.reward_text,
                        })}
                    </p>
                </div>
                {children}
            </div>
        </div>
    );
}
