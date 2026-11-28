<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

/** Canonicalizes the image MIME aliases accepted by the GD codecs. */
final class MimeTypeAliases
{
    private function __construct() {}

    public static function normalize(string $mimeType): string
    {
        return match (strtolower(trim($mimeType, " \t"))) {
            'image/pjpeg' => 'image/jpeg',
            'image/x-png' => 'image/png',
            'image/x-ms-bmp' => 'image/bmp',
            default => strtolower(trim($mimeType, " \t")),
        };
    }
}
