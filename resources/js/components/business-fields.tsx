import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { BusinessDetails, Locale } from '@/types';

type BusinessFieldErrors = Partial<
    Record<'name' | 'logo' | 'default_locale', string>
>;

export default function BusinessFields({
    business,
    errors,
}: {
    business?: BusinessDetails;
    errors: BusinessFieldErrors;
}) {
    const { t, locale, locales } = useTranslation();
    const defaultLocale: Locale = business?.default_locale ?? locale;

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="name">{t('Business name')}</Label>
                <Input
                    id="name"
                    name="name"
                    defaultValue={business?.name}
                    required
                    autoComplete="organization"
                    placeholder={t('Business name')}
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="logo">{t('Logo')}</Label>
                {business?.logo_url && (
                    <img
                        src={business.logo_url}
                        alt={t('Current logo')}
                        className="size-16 rounded-md border object-contain"
                    />
                )}
                <Input
                    id="logo"
                    name="logo"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                />
                <InputError message={errors.logo} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="default_locale">{t('Default language')}</Label>
                <Select name="default_locale" defaultValue={defaultLocale}>
                    <SelectTrigger id="default_locale" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {locales.map((option) => (
                            <SelectItem
                                key={option.value}
                                value={option.value}
                                lang={option.value}
                            >
                                {option.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Your join page and posters use this language by default.',
                    )}
                </p>
                <InputError message={errors.default_locale} />
            </div>
        </>
    );
}
