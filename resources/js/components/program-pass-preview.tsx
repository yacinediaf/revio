import { QrCode } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { Locale, LocalizedText } from '@/types';

type Props = {
    locale: Locale;
    businessName: string;
    name: LocalizedText;
    rewardText: LocalizedText;
    backgroundColor: string;
    logoUrl: string | null;
    heroImageUrl: string | null;
    stampsRequired: number;
};

/**
 * The text in the given locale, falling back to French like the pass does.
 */
function translationIn(text: LocalizedText, locale: Locale): string {
    return text[locale]?.trim() || text.fr;
}

/**
 * Whether dark text reads better than white text on the given hex color.
 */
function prefersDarkText(hexColor: string): boolean {
    const match = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(hexColor);

    if (!match) {
        return false;
    }

    const [red, green, blue] = match
        .slice(1)
        .map((channel) => parseInt(channel, 16) / 255)
        .map((channel) =>
            channel <= 0.03928
                ? channel / 12.92
                : ((channel + 0.055) / 1.055) ** 2.4,
        );

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue > 0.4;
}

/**
 * A preview of the wallet pass a new customer receives, updated as the owner edits the program.
 */
export default function ProgramPassPreview({
    locale,
    businessName,
    name,
    rewardText,
    backgroundColor,
    logoUrl,
    heroImageUrl,
    stampsRequired,
}: Props) {
    const { t } = useTranslation();
    const isValidColor = /^#[0-9a-f]{6}$/i.test(backgroundColor);
    const color = isValidColor ? backgroundColor : '#1F2937';
    const darkText = prefersDarkText(color);
    const stampCount = Math.min(Math.max(stampsRequired || 0, 0), 50);

    return (
        <div
            lang={locale}
            dir={locale === 'ar' ? 'rtl' : 'ltr'}
            data-test="pass-preview"
            className={cn(
                'mx-auto w-full max-w-xs overflow-hidden rounded-2xl shadow-lg',
                darkText ? 'text-neutral-900' : 'text-white',
            )}
            style={{ backgroundColor: color }}
        >
            <div className="flex items-center gap-3 p-4">
                {logoUrl ? (
                    <img
                        src={logoUrl}
                        alt=""
                        className="size-10 rounded-full bg-white object-contain"
                    />
                ) : (
                    <div className="size-10 rounded-full bg-white/30" />
                )}
                <p className="truncate text-sm font-medium">{businessName}</p>
            </div>

            <div className="space-y-1 px-4 pb-4">
                <p className="text-xs opacity-75">{t('Loyalty card')}</p>
                <p className="text-xl leading-tight font-semibold break-words">
                    {translationIn(name, locale) || t('Card name')}
                </p>
            </div>

            <div className="grid grid-cols-2 gap-4 px-4 pb-4 text-sm">
                <div className="min-w-0">
                    <p className="text-xs opacity-75">{t('Stamps')}</p>
                    <p className="font-medium" dir="ltr">
                        0 / {stampCount}
                    </p>
                </div>
                <div className="min-w-0">
                    <p className="text-xs opacity-75">{t('Reward')}</p>
                    <p className="font-medium break-words">
                        {translationIn(rewardText, locale) || '—'}
                    </p>
                </div>
            </div>

            <div className="flex flex-wrap gap-1.5 px-4 pb-4" aria-hidden>
                {Array.from({ length: stampCount }, (_, index) => (
                    <span
                        key={index}
                        className={cn(
                            'size-4 rounded-full border-2',
                            darkText
                                ? 'border-neutral-900/40'
                                : 'border-white/60',
                        )}
                    />
                ))}
            </div>

            <div className="flex justify-center px-4 pb-4">
                <div className="rounded-lg bg-white p-3 text-neutral-900">
                    <QrCode className="size-20" strokeWidth={1.25} />
                </div>
            </div>

            {heroImageUrl && (
                <img
                    src={heroImageUrl}
                    alt=""
                    className="aspect-[3/1] w-full object-cover"
                />
            )}
        </div>
    );
}
