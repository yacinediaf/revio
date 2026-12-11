import { Head, usePage } from '@inertiajs/react';
import { Download, Printer } from 'lucide-react';
import Heading from '@/components/heading';
import ProgramForm from '@/components/program-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { index, poster, qr } from '@/routes/programs';
import type { BusinessBranding, ProgramDetails } from '@/types';

type Props = {
    business: BusinessBranding;
    program: ProgramDetails;
};

export default function ProgramEdit({ business, program }: Props) {
    const { t, locales } = useTranslation();
    const { currentBusiness } = usePage().props;

    return (
        <>
            <Head title={program.name.fr} />

            <div className="space-y-10 p-4">
                <div className="flex flex-wrap items-center gap-2">
                    <Heading
                        title={program.name.fr}
                        description={t('Edit the card and print its QR code')}
                    />
                    {program.archived && (
                        <Badge variant="secondary">{t('Archived')}</Badge>
                    )}
                </div>

                <section className="space-y-4 rounded-xl border p-4">
                    <Heading
                        variant="small"
                        title={t('Join QR code')}
                        description={t(
                            'Customers scan it to get their loyalty card.',
                        )}
                    />
                    <p
                        className="font-mono text-sm break-all text-muted-foreground"
                        dir="ltr"
                    >
                        {program.join_url}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a href={qr.url([program.id, 'png'])} download>
                                <Download />
                                PNG
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={qr.url([program.id, 'svg'])} download>
                                <Download />
                                SVG
                            </a>
                        </Button>
                        {locales.map((option) => (
                            <Button
                                key={option.value}
                                variant="outline"
                                asChild
                            >
                                <a
                                    href={poster.url(program.id, {
                                        query: { locale: option.value },
                                    })}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer />
                                    {t('A5 poster')} ({option.name})
                                </a>
                            </Button>
                        ))}
                    </div>
                </section>

                {/* Remount the editor when the user switches business. */}
                <ProgramForm
                    key={`${currentBusiness?.id}-${program.id}`}
                    business={business}
                    program={program}
                />
            </div>
        </>
    );
}

ProgramEdit.layout = {
    breadcrumbs: [
        {
            title: 'Programs',
            href: index(),
        },
    ],
};
