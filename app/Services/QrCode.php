<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code rendering for secret share links (Slice 4).
 *
 * Backed by bacon/bacon-qr-code (composer require — see SETUP.md Slice 4).
 * We render SVG by default: no Imagick dependency, scales crisply, and embeds
 * inline in the dashboard modal. A PNG helper is provided for export/download
 * (requires the Imagick PHP extension).
 *
 * SECURITY NOTE: the QR encodes whatever URL the caller passes. For a secret
 * share link that is `/s/{id}#{key}`. The `#key` fragment is client-held and is
 * only included when the sharing user chooses to bake it into the QR — the
 * server never sees or stores the key. Encoding the fragment travels only to
 * the scanner's device, never to our servers, so zero-knowledge is preserved.
 */
final class QrCode
{
    /**
     * Render a share URL as an inline SVG QR code.
     */
    public static function svg(string $data, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($data);
    }

    /**
     * Render a share URL as a PNG QR code (requires Imagick).
     */
    public static function png(string $data, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new ImagickImageBackEnd()
        );

        return (new Writer($renderer))->writeString($data);
    }
}
