<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

/** Validates facade settings without resolving a codec or loading GD. */
final class ImageEncodingValidator
{
    private function __construct() {}

    public static function firstError(
        ?int $quality = null,
        ?int $compressionLevel = null,
        ?int $avifSpeed = null,
        ?ImageEncodingOptionsInterface $encodingOptions = null,
    ): ?string {
        if ($encodingOptions !== null && ($quality !== null || $compressionLevel !== null || $avifSpeed !== null)) {
            return 'Explicit encoding options cannot be combined with convenience encoding settings.';
        }
        if ($quality !== null && ($quality < 0 || $quality > 100)) {
            return self::invalidQualityMessage($quality);
        }
        if ($compressionLevel !== null && ($compressionLevel < 0 || $compressionLevel > 9)) {
            return 'PNG compression level must be between 0 and 9.';
        }
        if ($avifSpeed !== null && ($avifSpeed < 0 || $avifSpeed > 10)) {
            return 'AVIF speed must be between 0 and 10.';
        }
        if ($compressionLevel !== null && ($quality !== null || $avifSpeed !== null)) {
            return 'PNG compression level cannot be combined with lossy codec settings.';
        }

        return null;
    }

    public static function invalidQualityMessage(int $quality): string
    {
        return sprintf('Image quality must be between 0 and 100, %d given.', $quality);
    }
}
