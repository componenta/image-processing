<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

/** Runtime availability of the native operations required for an entire codec pair. @internal */
final class GdCapabilities
{
    private function __construct() {}

    public static function supports(string $source, string $target): bool
    {
        $encoder = match ($target) {
            'image/jpeg' => 'imagejpeg',
            'image/png' => 'imagepng',
            'image/webp' => 'imagewebp',
            'image/avif' => 'imageavif',
            default => null,
        };
        if ($encoder === null || !self::hasFunctions([
            'imagetypes', 'imagecreatefromstring', 'getimagesizefromstring',
            'imagesx', 'imagesy', 'set_error_handler', 'restore_error_handler',
            'ob_start', 'ob_get_level', 'ob_end_flush', 'ob_end_clean', $encoder,
        ])) {
            return false;
        }
        $sourceFlag = self::formatFlag($source);
        $targetFlag = self::formatFlag($target);
        $types = imagetypes();
        if ($sourceFlag === 0 || $targetFlag === 0
            || ($types & $sourceFlag) === 0 || ($types & $targetFlag) === 0) {
            return false;
        }

        // A codec pair must be able to handle all its supported image features.
        // The EXIF requirement only applies to JPEG input, not JPEG output.
        if ($source === 'image/jpeg' && !self::hasFunctions([
            'exif_read_data', 'fopen', 'fwrite', 'rewind', 'fclose', 'imageflip', 'imagerotate',
        ])) {
            return false;
        }
        if ($target === 'image/jpeg') {
            return $source === 'image/jpeg' || self::hasFunctions([
                'imagecreatetruecolor', 'imagecolorallocate', 'imagefill', 'imagecopy',
            ]);
        }
        if (!self::hasFunctions([
            'imageistruecolor', 'imagecolortransparent', 'imagealphablending', 'imagesavealpha',
        ])) {
            return false;
        }
        if ($target === 'image/png') {
            return $source !== 'image/png' || self::hasFunctions(['imagecolorsforindex', 'imagecolorset']);
        }

        return self::hasFunctions([
            'imagepalettetotruecolor', 'imagecreatetruecolor', 'imagecolorallocatealpha',
            'imagefill', 'imagecopy',
        ]);
    }

    private static function formatFlag(string $mime): int
    {
        return match ($mime) {
            'image/jpeg' => IMG_JPG,
            'image/png' => IMG_PNG,
            'image/webp' => IMG_WEBP,
            'image/avif' => defined('IMG_AVIF') ? IMG_AVIF : 0,
            'image/bmp' => IMG_BMP,
            default => 0,
        };
    }

    /** @param list<string> $functions */
    private static function hasFunctions(array $functions): bool
    {
        foreach ($functions as $function) {
            if (!function_exists($function)) {
                return false;
            }
        }
        return true;
    }
}
