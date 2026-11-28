<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

/** Canonicalizes recognized image MIME aliases without restricting custom formats. */
final class MimeTypeAliases
{
    private function __construct() {}

    public static function normalize(string $mimeType): string
    {
        $normalized = strtolower(trim($mimeType, " \t"));
        return match ($normalized) {
            'image/jpg', 'image/pjpeg' => 'image/jpeg',
            'image/x-png' => 'image/png',
            'image/x-ms-bmp' => 'image/bmp',
            default => $normalized,
        };
    }
}
