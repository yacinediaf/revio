import { Form, Head } from '@inertiajs/react';
import BusinessController from '@/actions/App/Http/Controllers/BusinessController';
import BusinessFields from '@/components/business-fields';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { create } from '@/routes/businesses';

export default function CreateBusiness() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Create a business')} />

            <div className="max-w-xl space-y-6 px-4 py-6">
                <Heading
                    title={t('Create a business')}
                    description={t(
                        'Your loyalty cards and customers are grouped under your business.',
                    )}
                />

                <Form
                    {...BusinessController.store.form()}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <BusinessFields errors={errors} />

                            <Button
                                disabled={processing}
                                data-test="create-business-button"
                            >
                                {t('Create business')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateBusiness.layout = {
    breadcrumbs: [
        {
            title: 'Create a business',
            href: create(),
        },
    ],
};
