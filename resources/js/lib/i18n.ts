import type {
    TextDirection,
    TranslationReplacements,
    Translations,
} from '@/types';

/**
 * Translate a string keyed by its English source text, the same way Laravel's
 * `__()` does: fall back to the key and swap `:name` placeholders.
 */
export function translate(
    translations: Translations,
    key: string,
    replacements: TranslationReplacements = {},
): string {
    return Object.entries(replacements)
        .sort(([a], [b]) => b.length - a.length)
        .reduce(
            (line, [name, value]) => line.replaceAll(`:${name}`, String(value)),
            translations[key] ?? key,
        );
}

/**
 * Keep the document's language and direction in step with the active locale.
 */
export function applyDocumentLocale(
    locale: string,
    direction: TextDirection,
): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.lang = locale;
    document.documentElement.dir = direction;
}
