import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { create, edit, index } from '@/routes/programs';
import type { ProgramListItem } from '@/types';

export default function ProgramIndex({
    programs,
}: {
    programs: ProgramListItem[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Programs')} />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={t('Programs')}
                        description={t(
                            'The loyalty cards your customers collect stamps on',
                        )}
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            {t('New program')}
                        </Link>
                    </Button>
                </div>

                {programs.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No programs yet. Create your first loyalty card.')}
                    </p>
                ) : (
                    <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {programs.map((program) => (
                            <li key={program.id}>
                                <Link
                                    href={edit(program.id)}
                                    className="flex h-full items-stretch overflow-hidden rounded-xl border transition-colors hover:bg-accent"
                                >
                                    <span
                                        className="w-2 shrink-0"
                                        style={{
                                            backgroundColor:
                                                program.background_color,
                                        }}
                                    />
                                    <span className="min-w-0 flex-1 space-y-1 p-4">
                                        <span className="flex items-center gap-2">
                                            <span className="truncate font-medium">
                                                {program.name}
                                            </span>
                                            {program.archived && (
                                                <Badge variant="secondary">
                                                    {t('Archived')}
                                                </Badge>
                                            )}
                                        </span>
                                        <span className="block truncate text-sm text-muted-foreground">
                                            {program.reward_text}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {t(':count stamps for the reward', {
                                                count: program.stamps_required,
                                            })}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

ProgramIndex.layout = {
    breadcrumbs: [
        {
            title: 'Programs',
            href: index(),
        },
    ],
};
