<?php

namespace App\Enums;

enum Locale: string
{
    case French = 'fr';
    case Arabic = 'ar';
    case English = 'en';

    /**
     * The locale used when no supported preference is known.
     */
    public static function fallback(): self
    {
        return self::French;
    }

    /**
     * The locale the current request is served in.
     */
    public static function current(): self
    {
        return self::from(app()->getLocale());
    }

    /**
     * The supported locale codes.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The locale's name, written in its own language.
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::French => 'Français',
            self::Arabic => 'العربية',
            self::English => 'English',
        };
    }

    /**
     * The text direction of the locale's script.
     */
    public function direction(): string
    {
        return $this === self::Arabic ? 'rtl' : 'ltr';
    }
}
