@php
    $lang = $posterLocale->value;
    $logoUrl = $program->logo_url;
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $posterLocale->direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Poster') }} · {{ $program->nameIn($posterLocale) }}</title>
        <style>
            @page {
                size: A5;
                margin: 0;
            }

            * {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
                background: #e5e7eb;
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', 'Noto Sans', sans-serif;
                color: #111827;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .toolbar {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                justify-content: center;
                align-items: center;
                padding: 1rem;
                font-size: 0.875rem;
            }

            .toolbar a,
            .toolbar button {
                border: 1px solid #d1d5db;
                border-radius: 0.375rem;
                background: #fff;
                color: inherit;
                padding: 0.375rem 0.75rem;
                font: inherit;
                text-decoration: none;
                cursor: pointer;
            }

            .toolbar a[aria-current='true'] {
                background: #111827;
                border-color: #111827;
                color: #fff;
            }

            .toolbar button {
                background: #111827;
                border-color: #111827;
                color: #fff;
            }

            .poster {
                width: 148mm;
                height: 210mm;
                margin: 0 auto 2rem;
                display: flex;
                flex-direction: column;
                overflow: hidden;
                background: #fff;
                box-shadow: 0 10px 30px rgb(0 0 0 / 0.15);
            }

            .poster__header {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 5mm;
                padding: 12mm 10mm 10mm;
                background: {{ $program->background_color }};
                color: #fff;
                text-align: center;
            }

            .poster__logo {
                width: 24mm;
                height: 24mm;
                border-radius: 4mm;
                background: #fff;
                object-fit: contain;
                padding: 2mm;
            }

            .poster__name {
                margin: 0;
                font-size: 26pt;
                line-height: 1.15;
                font-weight: 700;
            }

            .poster__reward {
                margin: 0;
                font-size: 14pt;
                opacity: 0.9;
            }

            .poster__body {
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 6mm;
                padding: 8mm 10mm 10mm;
                text-align: center;
            }

            .poster__qr {
                width: 80mm;
                height: 80mm;
            }

            .poster__qr svg {
                width: 100%;
                height: 100%;
            }

            .poster__cta {
                margin: 0;
                font-size: 20pt;
                font-weight: 700;
                line-height: 1.2;
            }

            .poster__url {
                margin: 0;
                font-size: 9pt;
                color: #6b7280;
                direction: ltr;
                word-break: break-all;
            }

            .poster__business {
                margin: 0;
                font-size: 11pt;
                color: #374151;
            }

            @media print {
                html,
                body {
                    background: #fff;
                }

                .toolbar {
                    display: none;
                }

                .poster {
                    margin: 0;
                    box-shadow: none;
                }
            }
        </style>
    </head>
    <body>
        <nav class="toolbar" dir="{{ $direction ?? 'ltr' }}" lang="{{ app()->getLocale() }}" aria-label="{{ __('Poster language') }}">
            @foreach ($locales as $locale)
                <a
                    href="{{ route('programs.poster', ['program' => $program, 'locale' => $locale->value]) }}"
                    lang="{{ $locale->value }}"
                    aria-current="{{ $locale === $posterLocale ? 'true' : 'false' }}"
                >{{ $locale->nativeName() }}</a>
            @endforeach
            <button type="button" onclick="window.print()">{{ __('Print') }}</button>
        </nav>

        <main class="poster">
            <header class="poster__header">
                @if ($logoUrl !== null)
                    <img class="poster__logo" src="{{ $logoUrl }}" alt="{{ $program->business->name }}">
                @endif
                <h1 class="poster__name">{{ $program->nameIn($posterLocale) }}</h1>
                <p class="poster__reward">{{ $program->rewardTextIn($posterLocale) }}</p>
            </header>

            <section class="poster__body">
                <div class="poster__qr" role="img" aria-label="{{ __('Join QR code', locale: $lang) }}">{!! $qrCode !!}</div>
                <p class="poster__cta">{{ __('Scan to get your loyalty card', locale: $lang) }}</p>
                <p class="poster__url">{{ $program->joinUrl() }}</p>
                <p class="poster__business">{{ $program->business->name }}</p>
            </section>
        </main>
    </body>
</html>
