import { Form, Head, usePage } from '@inertiajs/react';
import BusinessController from '@/actions/App/Http/Controllers/BusinessController';
import BusinessFields from '@/components/business-fields';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { edit } from '@/routes/business';
import type { BusinessDetails } from '@/types';

export default function Business({ business }: { business: BusinessDetails }) {
    const { t } = useTranslation();
    const { currentBusiness } = usePage().props;

    return (
        <>
            <Head title={t('Business settings')} />

            <h1 className="sr-only">{t('Business settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Business')}
                    description={t(
                        "Update your business's name, logo and default language",
                    )}
                />

                <Form
                    {...BusinessController.update.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={['logo']}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            {/* Remount the uncontrolled fields when the user switches business. */}
                            <BusinessFields
                                key={currentBusiness?.id}
                                business={business}
                                errors={errors}
                            />

                            <Button
                                disabled={processing}
                                data-test="update-business-button"
                            >
                                {t('Save')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Business.layout = {
    breadcrumbs: [
        {
            title: 'Business settings',
            href: edit(),
        },
    ],
};
