<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

/** Validates facade and built-in codec settings without loading GD. */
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
        if ($quality !== null && !self::validQuality($quality)) {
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

    /** Check the configured quality or PNG level for a canonical built-in target. */
    public static function defaultError(string $targetMimeType, int $value): ?string
    {
        return match ($targetMimeType) {
            'image/png' => self::firstError(compressionLevel: $value),
            'image/jpeg', 'image/webp', 'image/avif' => self::validQuality($value)
                ? null
                : sprintf('Default quality must be between 0 and 100, %d given.', $value),
            default => null,
        };
    }

    /** Check already validated convenience settings against a canonical built-in target. */
    public static function targetError(
        string $targetMimeType,
        ?int $quality = null,
        ?int $compressionLevel = null,
        ?int $avifSpeed = null,
    ): ?string {
        $unsupported = 'Options are not supported by this image codec.';

        return match ($targetMimeType) {
            'image/png' => $quality !== null || $avifSpeed !== null
                ? 'PNG supports compressionLevel, not quality or avifSpeed.'
                : null,
            'image/jpeg', 'image/webp' => $compressionLevel !== null || $avifSpeed !== null ? $unsupported : null,
            'image/avif' => $compressionLevel !== null ? $unsupported : null,
            default => null,
        };
    }

    public static function invalidQualityMessage(int $quality): string
    {
        return sprintf('Image quality must be between 0 and 100, %d given.', $quality);
    }

    private static function validQuality(int $quality): bool
    {
        return $quality >= 0 && $quality <= 100;
    }
}
