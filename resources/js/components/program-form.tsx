import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';
import ProgramController from '@/actions/App/Http/Controllers/ProgramController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import ProgramPassPreview from '@/components/program-pass-preview';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useTranslation } from '@/hooks/use-translation';
import type {
    BusinessBranding,
    Locale,
    LocalizedText,
    ProgramDefaults,
    ProgramDetails,
    ProgramType,
} from '@/types';

type ProgramFormData = {
    type: ProgramType;
    name: LocalizedText;
    reward_text: LocalizedText;
    background_color: string;
    logo: File | null;
    hero_image: File | null;
    remove_hero_image: boolean;
    stamps_required: number | string;
    stamp_cooldown_minutes: number | string;
};

type Props = {
    business: BusinessBranding;
} & (
    | { program: ProgramDetails; defaults?: never }
    | { program?: never; defaults: ProgramDefaults }
);

const emptyText: LocalizedText = { fr: '', ar: '', en: '' };

/**
 * A preview URL for a file the owner picked, released when the file changes.
 */
function useFilePreviewUrl(file: File | null): string | null {
    const url = useMemo(
        () => (file ? URL.createObjectURL(file) : null),
        [file],
    );

    useEffect(
        () => () => {
            if (url) {
                URL.revokeObjectURL(url);
            }
        },
        [url],
    );

    return url;
}

/**
 * The program editor, shared by the create and edit pages, with a live pass preview.
 */
export default function ProgramForm({ business, program, defaults }: Props) {
    const { t, locale, locales } = useTranslation();
    const [previewLocale, setPreviewLocale] = useState<Locale>(locale);

    const form = useForm<ProgramFormData>({
        type: program?.type ?? 'stamps',
        name: program?.name ?? emptyText,
        reward_text: program?.reward_text ?? emptyText,
        background_color:
            program?.background_color ?? defaults!.background_color,
        logo: null,
        hero_image: null,
        remove_hero_image: false,
        stamps_required: program?.stamps_required ?? defaults!.stamps_required,
        stamp_cooldown_minutes:
            program?.stamp_cooldown_minutes ?? defaults!.stamp_cooldown_minutes,
    });
    const { data, setData, processing } = form;
    const errors = form.errors as Record<string, string | undefined>;

    const logoPreviewUrl = useFilePreviewUrl(data.logo);
    const heroPreviewUrl = useFilePreviewUrl(data.hero_image);
    const currentHeroUrl = data.remove_hero_image
        ? null
        : (program?.hero_image_url ?? null);

    const setTranslation = (
        field: 'name' | 'reward_text',
        translationLocale: Locale,
        value: string,
    ) => setData(field, { ...data[field], [translationLocale]: value });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (program) {
            // Files only travel in a POST, so the update is spoofed as a PUT.
            form.transform(({ type: _type, ...fields }) => ({
                ...fields,
                _method: 'put',
            }));
            form.post(ProgramController.update.url(program.id), {
                preserveScroll: true,
                onSuccess: () =>
                    form.reset('logo', 'hero_image', 'remove_hero_image'),
            });

            return;
        }

        form.post(ProgramController.store.url());
    };

    return (
        <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <form onSubmit={submit} className="space-y-8">
                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('Card')}
                        description={t(
                            'French is required. Customers see Arabic or English when you fill them in, and French otherwise.',
                        )}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="type">{t('Program type')}</Label>
                        <Select
                            value={data.type}
                            onValueChange={(value) =>
                                setData('type', value as ProgramType)
                            }
                            disabled={program !== undefined}
                        >
                            <SelectTrigger id="type" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="stamps">
                                    {t('Stamps')}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError message={errors.type} />
                    </div>

                    {locales.map((option) => (
                        <div
                            key={option.value}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor={`name-${option.value}`}>
                                    {t('Card name')} ({option.name})
                                </Label>
                                <Input
                                    id={`name-${option.value}`}
                                    lang={option.value}
                                    dir="auto"
                                    value={data.name[option.value]}
                                    onChange={(event) =>
                                        setTranslation(
                                            'name',
                                            option.value,
                                            event.target.value,
                                        )
                                    }
                                    onFocus={() =>
                                        setPreviewLocale(option.value)
                                    }
                                    required={option.value === 'fr'}
                                    maxLength={60}
                                />
                                <InputError
                                    message={errors[`name.${option.value}`]}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`reward-${option.value}`}>
                                    {t('Reward')} ({option.name})
                                </Label>
                                <Input
                                    id={`reward-${option.value}`}
                                    lang={option.value}
                                    dir="auto"
                                    value={data.reward_text[option.value]}
                                    onChange={(event) =>
                                        setTranslation(
                                            'reward_text',
                                            option.value,
                                            event.target.value,
                                        )
                                    }
                                    onFocus={() =>
                                        setPreviewLocale(option.value)
                                    }
                                    required={option.value === 'fr'}
                                    maxLength={120}
                                />
                                <InputError
                                    message={
                                        errors[`reward_text.${option.value}`]
                                    }
                                />
                            </div>
                        </div>
                    ))}
                </section>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('Design')}
                        description={t(
                            'Images must be JPG, PNG or WebP. Without a logo, the pass uses your business logo.',
                        )}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="background_color">
                            {t('Background color')}
                        </Label>
                        <div className="flex gap-2">
                            <Input
                                type="color"
                                aria-label={t('Background color')}
                                value={
                                    /^#[0-9a-f]{6}$/i.test(
                                        data.background_color,
                                    )
                                        ? data.background_color
                                        : '#000000'
                                }
                                onChange={(event) =>
                                    setData(
                                        'background_color',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                className="w-14 p-1"
                            />
                            <Input
                                id="background_color"
                                dir="ltr"
                                value={data.background_color}
                                onChange={(event) =>
                                    setData(
                                        'background_color',
                                        event.target.value,
                                    )
                                }
                                pattern="#[0-9A-Fa-f]{6}"
                                required
                                className="font-mono"
                            />
                        </div>
                        <InputError message={errors.background_color} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="logo">{t('Logo')}</Label>
                        <Input
                            id="logo"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={(event) =>
                                setData('logo', event.target.files?.[0] ?? null)
                            }
                        />
                        <InputError message={errors.logo} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="hero_image">
                            {t('Hero image (optional)')}
                        </Label>
                        <Input
                            id="hero_image"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={(event) =>
                                setData(
                                    'hero_image',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'A wide banner shown at the bottom of the pass, ideally 1032 × 336 pixels.',
                            )}
                        </p>
                        {program?.hero_image_url && !data.hero_image && (
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="remove_hero_image"
                                    checked={data.remove_hero_image}
                                    onCheckedChange={(checked) =>
                                        setData(
                                            'remove_hero_image',
                                            checked === true,
                                        )
                                    }
                                />
                                <Label htmlFor="remove_hero_image">
                                    {t('Remove the hero image')}
                                </Label>
                            </div>
                        )}
                        <InputError message={errors.hero_image} />
                    </div>
                </section>

                <section className="space-y-4">
                    <Heading variant="small" title={t('Rules')} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="stamps_required">
                                {t('Stamps for the reward')}
                            </Label>
                            <Input
                                id="stamps_required"
                                type="number"
                                min={1}
                                max={50}
                                value={data.stamps_required}
                                onChange={(event) =>
                                    setData(
                                        'stamps_required',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={errors.stamps_required} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="stamp_cooldown_minutes">
                                {t('Minutes between two stamps')}
                            </Label>
                            <Input
                                id="stamp_cooldown_minutes"
                                type="number"
                                min={0}
                                value={data.stamp_cooldown_minutes}
                                onChange={(event) =>
                                    setData(
                                        'stamp_cooldown_minutes',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'Stops the same customer from being stamped twice in one visit.',
                                )}
                            </p>
                            <InputError
                                message={errors.stamp_cooldown_minutes}
                            />
                        </div>
                    </div>
                </section>

                <Button disabled={processing} data-test="save-program-button">
                    {program ? t('Save') : t('Create program')}
                </Button>
            </form>

            <aside className="space-y-4 lg:sticky lg:top-4 lg:self-start">
                <div className="flex items-center justify-between gap-2">
                    <p className="text-sm font-medium">{t('Preview')}</p>
                    <ToggleGroup
                        type="single"
                        size="sm"
                        variant="outline"
                        value={previewLocale}
                        onValueChange={(value) =>
                            value && setPreviewLocale(value as Locale)
                        }
                    >
                        {locales.map((option) => (
                            <ToggleGroupItem
                                key={option.value}
                                value={option.value}
                                aria-label={option.name}
                            >
                                {option.value.toUpperCase()}
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>
                </div>

                <ProgramPassPreview
                    locale={previewLocale}
                    businessName={business.name}
                    name={data.name}
                    rewardText={data.reward_text}
                    backgroundColor={data.background_color}
                    logoUrl={
                        logoPreviewUrl ?? program?.logo_url ?? business.logo_url
                    }
                    heroImageUrl={heroPreviewUrl ?? currentHeroUrl}
                    stampsRequired={Number(data.stamps_required)}
                />
            </aside>
        </div>
    );
}
