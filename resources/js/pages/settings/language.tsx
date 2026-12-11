import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import LanguageTabs from '@/components/language-tabs';
import { useTranslation } from '@/hooks/use-translation';
import { edit as editLanguage } from '@/routes/language';

export default function Language() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Language settings')} />

            <h1 className="sr-only">{t('Language settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Language settings')}
                    description={t(
                        'Choose the language of your dashboard and emails',
                    )}
                />
                <LanguageTabs />
            </div>
        </>
    );
}

Language.layout = {
    breadcrumbs: [
        {
            title: 'Language settings',
            href: editLanguage(),
        },
    ],
};
