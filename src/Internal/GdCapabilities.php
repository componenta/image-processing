<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

/** Runtime availability of the native operations required for an entire codec pair. @internal */
final class GdCapabilities
{
    private function __construct() {}

    public static function supports(ImageFormat $source, ImageFormat $target): bool
    {
        $encoder = match ($target) {
            ImageFormat::Jpeg => 'imagejpeg',
            ImageFormat::Png => 'imagepng',
            ImageFormat::Webp => 'imagewebp',
            ImageFormat::Avif => 'imageavif',
            ImageFormat::Bmp => null,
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
        if ($source === ImageFormat::Jpeg && !self::hasFunctions([
            'exif_read_data', 'fopen', 'fwrite', 'rewind', 'fclose', 'imageflip', 'imagerotate',
        ])) {
            return false;
        }
        if ($target === ImageFormat::Jpeg) {
            return $source === ImageFormat::Jpeg || self::hasFunctions([
                'imagecreatetruecolor', 'imagecolorallocate', 'imagefill', 'imagecopy',
            ]);
        }
        if (!self::hasFunctions([
            'imageistruecolor', 'imagecolortransparent', 'imagealphablending', 'imagesavealpha',
        ])) {
            return false;
        }
        if ($target === ImageFormat::Png) {
            return $source !== ImageFormat::Png || self::hasFunctions(['imagecolorsforindex', 'imagecolorset']);
        }

        return self::hasFunctions([
            'imagepalettetotruecolor', 'imagecreatetruecolor', 'imagecolorallocatealpha',
            'imagefill', 'imagecopy',
        ]);
    }

    public static function supportsGeometry(GeometryPlan $plan): bool
    {
        return self::hasFunctions([
            'imageistruecolor', 'imagepalettetotruecolor', 'imagecolortransparent',
            'imagecreatetruecolor', 'imagealphablending', 'imagesavealpha',
            'imagecolorallocatealpha', 'imagefill', 'imagecopy',
        ]) && (($plan->width === $plan->sourceWidth && $plan->height === $plan->sourceHeight)
            || function_exists('imagecopyresampled'));
    }

    private static function formatFlag(ImageFormat $mime): int
    {
        return match ($mime) {
            ImageFormat::Jpeg => IMG_JPG,
            ImageFormat::Png => IMG_PNG,
            ImageFormat::Webp => IMG_WEBP,
            ImageFormat::Avif => defined('IMG_AVIF') ? IMG_AVIF : 0,
            ImageFormat::Bmp => IMG_BMP,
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
