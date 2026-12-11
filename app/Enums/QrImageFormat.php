<?php

namespace App\Enums;

use App\Support\QrCode;

enum QrImageFormat: string
{
    case Png = 'png';
    case Svg = 'svg';

    /**
     * The given text rendered as a QR code image in this format.
     */
    public function render(string $text): string
    {
        return match ($this) {
            self::Png => QrCode::png($text),
            self::Svg => QrCode::svg($text),
        };
    }

    /**
     * The MIME type of an image in this format.
     */
    public function contentType(): string
    {
        return match ($this) {
            self::Png => 'image/png',
            self::Svg => 'image/svg+xml',
        };
    }
}
