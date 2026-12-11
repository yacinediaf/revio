export type Locale = 'ar' | 'fr' | 'en';

export type TextDirection = 'ltr' | 'rtl';

export type LocaleOption = {
    value: Locale;
    name: string;
};

export type Translations = Record<string, string>;

export type TranslationReplacements = Record<string, string | number>;
