import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ProgramForm from '@/components/program-form';
import { useTranslation } from '@/hooks/use-translation';
import { create, index } from '@/routes/programs';
import type { BusinessBranding, ProgramDefaults } from '@/types';

type Props = {
    business: BusinessBranding;
    defaults: ProgramDefaults;
};

export default function ProgramCreate({ business, defaults }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('New program')} />

            <div className="space-y-6 p-4">
                <Heading
                    title={t('New program')}
                    description={t(
                        'Design the loyalty card your customers add to their wallet',
                    )}
                />

                <ProgramForm business={business} defaults={defaults} />
            </div>
        </>
    );
}

ProgramCreate.layout = {
    breadcrumbs: [
        {
            title: 'Programs',
            href: index(),
        },
        {
            title: 'New program',
            href: create(),
        },
    ],
};
