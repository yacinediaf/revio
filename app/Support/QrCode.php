<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererInterface;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Renders QR codes, sized and padded to stay readable once printed.
 */
class QrCode
{
    /**
     * The width and height, in pixels, of a rendered QR code.
     */
    private const int SIZE = 1024;

    /**
     * The quiet zone around the code, in modules.
     */
    private const int MARGIN = 2;

    /**
     * The given text as a PNG QR code.
     */
    public static function png(string $text): string
    {
        return self::write(new GDLibRenderer(self::SIZE, self::MARGIN), $text);
    }

    /**
     * The given text as an SVG QR code.
     */
    public static function svg(string $text): string
    {
        return self::write(
            new ImageRenderer(new RendererStyle(self::SIZE, self::MARGIN), new SvgImageBackEnd),
            $text,
        );
    }

    /**
     * The given text as an SVG QR code to embed in an HTML page, without the XML declaration.
     */
    public static function inlineSvg(string $text): string
    {
        return trim(preg_replace('/^<\?xml[^>]*\?>/', '', self::svg($text)));
    }

    /**
     * The given text encoded with the medium error correction level, which tolerates a smudged print.
     */
    private static function write(RendererInterface $renderer, string $text): string
    {
        return (new Writer($renderer))->writeString($text, Encoder::DEFAULT_BYTE_MODE_ENCODING, ErrorCorrectionLevel::M());
    }
}
