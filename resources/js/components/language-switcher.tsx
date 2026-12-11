import { Check, Languages } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useLocaleSwitch } from '@/hooks/use-locale-switch';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export default function LanguageSwitcher({
    className = '',
}: {
    className?: string;
}) {
    const { t, locale, locales } = useTranslation();
    const switchLocale = useLocaleSwitch();
    const current = locales.find((option) => option.value === locale);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="sm"
                    className={cn('gap-2', className)}
                    aria-label={t('Language')}
                >
                    <Languages className="size-4" />
                    <span>{current?.name}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {locales.map((option) => (
                    <DropdownMenuItem
                        key={option.value}
                        lang={option.value}
                        onSelect={() => switchLocale(option.value)}
                    >
                        <span className="flex-1">{option.name}</span>
                        {option.value === locale && <Check />}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
