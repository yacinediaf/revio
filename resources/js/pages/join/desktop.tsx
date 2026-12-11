import { Head } from '@inertiajs/react';
import JoinShell from '@/components/join-shell';
import { useTranslation } from '@/hooks/use-translation';
import type { JoinProgramSummary } from '@/types';

type Props = {
    program: JoinProgramSummary;
    qrCode: string;
};

export default function JoinOnPhone({ program, qrCode }: Props) {
    const { t } = useTranslation();

    return (
        <JoinShell program={program}>
            <Head title={program.name} />

            <div className="space-y-4 text-center">
                <p className="text-sm">
                    {t(
                        'Your loyalty card lives on your phone. Scan this code with your phone camera to get it.',
                    )}
                </p>
                <div
                    className="mx-auto w-56 rounded-lg bg-white p-2 [&>svg]:h-auto [&>svg]:w-full"
                    dangerouslySetInnerHTML={{ __html: qrCode }}
                />
            </div>
        </JoinShell>
    );
}
