import { Head } from '@inertiajs/react';
import { CircleCheck, Wallet } from 'lucide-react';
import JoinShell from '@/components/join-shell';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';
import type { JoinedCard, JoinProgramSummary } from '@/types';

type Props = {
    program: JoinProgramSummary;
    card: JoinedCard;
};

export default function JoinedProgram({ program, card }: Props) {
    const { t } = useTranslation();

    return (
        <JoinShell program={program}>
            <Head title={program.name} />

            <div className="space-y-6 text-center">
                <div className="space-y-2">
                    <CircleCheck className="mx-auto size-10 text-green-600" />
                    <h2 className="text-lg font-medium">
                        {t('Welcome, :name!', { name: card.customer_name })}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {t("You're registered. Your card:")}{' '}
                        <span className="font-medium text-foreground">
                            {card.progress}
                        </span>
                    </p>
                </div>

                <Alert>
                    <Wallet />
                    <AlertTitle>
                        {card.wallet === 'google'
                            ? t('Google Wallet')
                            : t('Apple Wallet is coming soon')}
                    </AlertTitle>
                    <AlertDescription>
                        {card.wallet === 'google'
                            ? t(
                                  'Your card will be ready to save to Google Wallet very soon.',
                              )
                            : t(
                                  "You're registered. Until then, give your phone number at the counter to collect your stamps.",
                              )}
                    </AlertDescription>
                </Alert>
            </div>
        </JoinShell>
    );
}
