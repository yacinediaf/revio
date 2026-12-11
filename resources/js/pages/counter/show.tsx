import { Form, Head, usePage } from '@inertiajs/react';
import { Gift, Search, Stamp } from 'lucide-react';
import CounterController from '@/actions/App/Http/Controllers/CounterController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/counter';
import type { CounterCustomer, CounterEnrollment } from '@/types';

type Props = {
    phone: string | null;
    customer: CounterCustomer | null;
};

export default function Counter({ phone, customer }: Props) {
    const { t } = useTranslation();
    const { errors } = usePage().props;
    const actionErrors = (['stamp', 'redeem'] as const).flatMap((key) => {
        const error: unknown = errors[key];

        return typeof error === 'string' ? [error] : [];
    });

    return (
        <>
            <Head title={t('Counter')} />

            <div className="mx-auto w-full max-w-2xl space-y-6 p-4">
                <Heading
                    title={t('Counter')}
                    description={t(
                        'Look a customer up by the phone number they give you, then stamp or redeem their card',
                    )}
                />

                <Form {...CounterController.show.form()} className="grid gap-2">
                    {({ processing }) => (
                        <>
                            <Label htmlFor="phone">{t('Phone number')}</Label>
                            <div className="flex gap-2">
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    dir="ltr"
                                    required
                                    autoFocus
                                    inputMode="tel"
                                    autoComplete="off"
                                    placeholder="0555 12 34 56"
                                    defaultValue={phone ?? ''}
                                />
                                <Button type="submit" disabled={processing}>
                                    <Search />
                                    {t('Look up')}
                                </Button>
                            </div>
                            <InputError message={errors.phone} />
                        </>
                    )}
                </Form>

                {actionErrors.length > 0 && (
                    <Alert variant="destructive">
                        <AlertDescription>
                            {actionErrors.map((error) => (
                                <p key={error}>{error}</p>
                            ))}
                        </AlertDescription>
                    </Alert>
                )}

                {phone !== null && customer === null && !errors.phone && (
                    <p className="text-sm text-muted-foreground">
                        {t('No customer has this phone number.')}
                    </p>
                )}

                {customer !== null && (
                    <section className="space-y-4">
                        <div>
                            <h2 className="text-lg font-semibold">
                                {customer.full_name}
                            </h2>
                            <p
                                className="text-sm text-muted-foreground"
                                dir="ltr"
                            >
                                {customer.phone}
                            </p>
                        </div>

                        {customer.enrollments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {t('This customer has no cards yet.')}
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {customer.enrollments.map((enrollment) => (
                                    <EnrollmentCard
                                        key={enrollment.id}
                                        enrollment={enrollment}
                                    />
                                ))}
                            </ul>
                        )}
                    </section>
                )}
            </div>
        </>
    );
}

function EnrollmentCard({ enrollment }: { enrollment: CounterEnrollment }) {
    const { t, locale } = useTranslation();
    const nextStampAt =
        enrollment.next_stamp_at === null
            ? null
            : new Date(enrollment.next_stamp_at).toLocaleTimeString(locale, {
                  hour: '2-digit',
                  minute: '2-digit',
              });

    return (
        <li className="space-y-3 rounded-xl border p-4">
            <div className="flex flex-wrap items-center gap-2">
                <span className="font-medium">{enrollment.program_name}</span>
                {enrollment.reward_ready && <Badge>{t('Reward ready')}</Badge>}
                {enrollment.archived && (
                    <Badge variant="secondary">{t('Archived')}</Badge>
                )}
            </div>

            <p className="text-sm text-muted-foreground">
                {enrollment.progress}
            </p>

            <div className="flex flex-wrap gap-2">
                <Form
                    {...CounterController.stamp.form(enrollment.id)}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                enrollment.archived ||
                                nextStampAt !== null
                            }
                        >
                            <Stamp />
                            {t('Add stamp')}
                        </Button>
                    )}
                </Form>

                {enrollment.reward_ready && (
                    <Form
                        {...CounterController.redeem.form(enrollment.id)}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="secondary"
                                disabled={processing || enrollment.archived}
                            >
                                <Gift />
                                {t('Redeem reward')}
                            </Button>
                        )}
                    </Form>
                )}
            </div>

            {nextStampAt !== null && !enrollment.archived && (
                <p className="text-sm text-muted-foreground">
                    {t('Can be stamped again at :time', { time: nextStampAt })}
                </p>
            )}
        </li>
    );
}

Counter.layout = {
    breadcrumbs: [
        {
            title: 'Counter',
            href: show(),
        },
    ],
};
