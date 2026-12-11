import { Form, Head } from '@inertiajs/react';
import JoinController from '@/actions/App/Http/Controllers/JoinController';
import InputError from '@/components/input-error';
import JoinShell from '@/components/join-shell';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import type { JoinProgramSummary } from '@/types';

type Props = {
    program: JoinProgramSummary;
};

export default function JoinProgram({ program }: Props) {
    const { t } = useTranslation();

    return (
        <JoinShell program={program}>
            <Head title={program.name} />

            <Form
                {...JoinController.store.form(program.slug)}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="full_name">{t('Full name')}</Label>
                            <Input
                                id="full_name"
                                name="full_name"
                                type="text"
                                required
                                autoFocus
                                autoComplete="name"
                                maxLength={255}
                            />
                            <InputError message={errors.full_name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">{t('Phone number')}</Label>
                            <Input
                                id="phone"
                                name="phone"
                                type="tel"
                                dir="ltr"
                                required
                                inputMode="tel"
                                autoComplete="tel"
                                placeholder="0555 12 34 56"
                            />
                            <InputError message={errors.phone} />
                        </div>

                        <div className="grid gap-2">
                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="consent"
                                    name="consent"
                                    required
                                    className="mt-0.5"
                                />
                                <Label
                                    htmlFor="consent"
                                    className="leading-snug font-normal"
                                >
                                    {t(
                                        'I agree that :business keeps my name and phone number to run my loyalty card.',
                                        { business: program.business_name },
                                    )}
                                </Label>
                            </div>
                            <PrivacyNotice
                                businessName={program.business_name}
                            />
                            <InputError message={errors.consent} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                            data-test="join-button"
                        >
                            {processing && <Spinner />}
                            {t('Get my loyalty card')}
                        </Button>
                    </>
                )}
            </Form>
        </JoinShell>
    );
}

function PrivacyNotice({ businessName }: { businessName: string }) {
    const { t } = useTranslation();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <button
                    type="button"
                    className="ms-7 text-start text-sm text-muted-foreground underline underline-offset-4"
                >
                    {t('Read the privacy notice')}
                </button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('Privacy notice')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            ':business collects your full name and phone number to create your loyalty card, record your stamps and rewards, and find your card when you give your number at the counter.',
                            { business: businessName },
                        )}
                    </DialogDescription>
                </DialogHeader>
                <div className="space-y-3 text-sm text-muted-foreground">
                    <p>
                        {t(
                            'Your data is stored by Revio on behalf of :business, is never sold, and is only shared with Google when you add the card to Google Wallet.',
                            { business: businessName },
                        )}
                    </p>
                    <p>
                        {t(
                            'You can ask :business at any time to see or delete your data. Deleting it also removes your card.',
                            { business: businessName },
                        )}
                    </p>
                </div>
            </DialogContent>
        </Dialog>
    );
}
