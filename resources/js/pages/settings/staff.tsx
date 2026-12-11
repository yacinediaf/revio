import { Form, Head } from '@inertiajs/react';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import StaffController from '@/actions/App/Http/Controllers/StaffController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/staff';
import type { PendingInvitation, StaffMember } from '@/types';

type Props = {
    members: StaffMember[];
    invitations: PendingInvitation[];
};

export default function Staff({ members, invitations }: Props) {
    const { t, locale } = useTranslation();
    const formatDate = (date: string) =>
        new Date(date).toLocaleDateString(locale);

    return (
        <>
            <Head title={t('Staff')} />

            <h1 className="sr-only">{t('Staff')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Invite staff')}
                    description={t(
                        'Staff can scan, look up, stamp and redeem cards, but cannot change your business or Programs',
                    )}
                />

                <Form
                    {...InvitationController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="off"
                                        placeholder="email@example.com"
                                    />
                                    <Button
                                        disabled={processing}
                                        data-test="invite-staff-button"
                                    >
                                        {t('Send invitation')}
                                    </Button>
                                </div>
                                <InputError message={errors.email} />
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <div className="space-y-6">
                <Heading variant="small" title={t('Pending invitations')} />

                {invitations.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No pending invitations.')}
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {invitations.map((invitation) => (
                            <li
                                key={invitation.id}
                                className="flex items-center justify-between gap-4 p-4"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">
                                        {invitation.email}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {t('Expires on :date', {
                                            date: formatDate(
                                                invitation.expires_at,
                                            ),
                                        })}
                                    </p>
                                </div>
                                <Form
                                    {...InvitationController.destroy.form(
                                        invitation.id,
                                    )}
                                    options={{ preserveScroll: true }}
                                >
                                    {({ processing }) => (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={processing}
                                        >
                                            {t('Revoke')}
                                        </Button>
                                    )}
                                </Form>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <div className="space-y-6">
                <Heading variant="small" title={t('Staff members')} />

                {members.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No staff members yet.')}
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {members.map((member) => (
                            <li
                                key={member.id}
                                className="flex items-center justify-between gap-4 p-4"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">
                                        {member.name}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {member.email}
                                    </p>
                                </div>
                                <Form
                                    {...StaffController.destroy.form(member.id)}
                                    options={{ preserveScroll: true }}
                                    onBefore={() =>
                                        confirm(
                                            t(
                                                'Remove :name from the business? They will lose access immediately.',
                                                { name: member.name },
                                            ),
                                        )
                                    }
                                >
                                    {({ processing }) => (
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            disabled={processing}
                                        >
                                            {t('Remove')}
                                        </Button>
                                    )}
                                </Form>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Staff.layout = {
    breadcrumbs: [
        {
            title: 'Staff',
            href: index(),
        },
    ],
};
