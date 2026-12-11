import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';

export default function InvalidInvitation() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Invitation')} />

            <div className="space-y-6 text-center">
                <p className="text-sm text-muted-foreground">
                    {t('Ask the business owner to send you a new invitation.')}
                </p>
                <TextLink href={home()} className="text-sm">
                    {t('Back')}
                </TextLink>
            </div>
        </>
    );
}

InvalidInvitation.layout = {
    title: 'This invitation is no longer valid',
    description: 'It has expired, been revoked or already been used.',
};
