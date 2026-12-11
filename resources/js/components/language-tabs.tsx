import type { HTMLAttributes } from 'react';
import { useLocaleSwitch } from '@/hooks/use-locale-switch';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export default function LanguageTabs({
    className = '',
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    const { locale, locales } = useTranslation();
    const switchLocale = useLocaleSwitch();

    return (
        <div
            className={cn(
                'inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800',
                className,
            )}
            {...props}
        >
            {locales.map((option) => (
                <button
                    key={option.value}
                    lang={option.value}
                    aria-pressed={locale === option.value}
                    onClick={() => switchLocale(option.value)}
                    className={cn(
                        'flex items-center rounded-md px-3.5 py-1.5 text-sm transition-colors',
                        locale === option.value
                            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
                    )}
                >
                    {option.name}
                </button>
            ))}
        </div>
    );
}
