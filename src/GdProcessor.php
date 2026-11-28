<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\Internal\GdCapabilities;
use Componenta\Image\Processing\Internal\GdDecoder;
use Componenta\Image\Processing\Internal\GdEncoder;
use Componenta\Image\Processing\Internal\GdImagePreparer;
use Componenta\Image\Processing\Internal\GdGeometry;
use Componenta\Image\Processing\Internal\ImageFormat;
use Componenta\Image\Processing\Internal\SourceInspector;

/** GD-backed processing of static raster image bytes. */
final class GdProcessor
{
    private function __construct() {}

    public static function supports(string $sourceMimeType, string $targetMimeType): bool
    {
        $source = ImageFormat::tryFrom(MimeTypeAliases::normalize($sourceMimeType));
        $target = ImageFormat::tryFrom($targetMimeType);
        return $source !== null && $target !== null && GdCapabilities::supports($source, $target);
    }

    /** @throws ImageProcessingException */
    public static function process(
        string $raw,
        ImageProcessingOptions $options,
        ImageProcessingLimits $limits = new ImageProcessingLimits(),
    ): string {
        $source = SourceInspector::inspect($raw, $options, $limits);
        $plan = $options->geometry === null ? null : GdGeometry::plan($source, $options->geometry, $limits);
        if ($plan !== null && !GdCapabilities::supportsGeometry($plan)) {
            throw new ImageProcessingException('Native image geometry operations are unavailable.');
        }
        if ($options->lossless && !defined('IMG_WEBP_LOSSLESS')) {
            throw new ImageProcessingException('Native lossless WebP encoding is unavailable.');
        }
        $image = GdDecoder::decode($raw, $source);
        if ($source->orientation !== 1) {
            $image = GdImagePreparer::orientJpeg($image, $source->orientation);
        }
        if ($plan !== null) {
            $image = GdGeometry::apply($image, $plan);
        }
        $image = GdImagePreparer::prepare($image, $source, $options, $plan !== null);
        return GdEncoder::encode($image, $options, $limits);
    }
}
