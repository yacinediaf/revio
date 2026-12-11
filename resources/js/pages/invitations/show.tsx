import { Form, Head, Link, usePage } from '@inertiajs/react';
import InvitationAcceptanceController from '@/actions/App/Http/Controllers/InvitationAcceptanceController';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { login, logout, register } from '@/routes';
import type { InvitationDetails } from '@/types';

type Props = {
    invitation: InvitationDetails;
    canAccept: boolean;
};

export default function ShowInvitation({ invitation, canAccept }: Props) {
    const { t } = useTranslation();
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('Invitation')} />

            <div className="space-y-6 text-center">
                <p className="text-sm">
                    {t(':business invited :email to join their team.', {
                        business: invitation.business_name,
                        email: invitation.email,
                    })}
                </p>

                {canAccept && (
                    <Form
                        {...InvitationAcceptanceController.store.form(
                            invitation.token,
                        )}
                    >
                        {({ processing }) => (
                            <Button
                                className="w-full"
                                disabled={processing}
                                data-test="accept-invitation-button"
                            >
                                {processing && <Spinner />}
                                {t('Accept invitation')}
                            </Button>
                        )}
                    </Form>
                )}

                {!auth.user && (
                    <div className="space-y-4">
                        <Button asChild className="w-full">
                            <Link href={register()}>
                                {t('Create an account')}
                            </Link>
                        </Button>
                        <p className="text-sm text-muted-foreground">
                            {t('Already have an account?')}{' '}
                            <TextLink href={login()}>{t('Log in')}</TextLink>
                        </p>
                    </div>
                )}

                {auth.user && !canAccept && (
                    <div className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'You are logged in as :email. Log in with the invited email to accept.',
                                { email: auth.user.email },
                            )}
                        </p>
                        <TextLink href={logout()} className="text-sm">
                            {t('Log out')}
                        </TextLink>
                    </div>
                )}
            </div>
        </>
    );
}

ShowInvitation.layout = {
    title: 'Join a team',
    description: 'You have been invited to work at a business',
};
