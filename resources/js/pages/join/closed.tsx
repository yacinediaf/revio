import { Head } from '@inertiajs/react';
import JoinShell from '@/components/join-shell';
import { useTranslation } from '@/hooks/use-translation';
import type { JoinProgramSummary } from '@/types';

type Props = {
    program: JoinProgramSummary;
};

export default function JoinClosed({ program }: Props) {
    const { t } = useTranslation();

    return (
        <JoinShell program={program}>
            <Head title={program.name} />

            <div className="space-y-2 text-center">
                <h2 className="text-lg font-medium">
                    {t('This loyalty card has ended')}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {t(
                        ':business no longer accepts new members for this card.',
                        {
                            business: program.business_name,
                        },
                    )}
                </p>
            </div>
        </JoinShell>
    );
}
