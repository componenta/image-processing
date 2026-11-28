<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\Internal\GdCapabilities;
use Componenta\Image\Processing\Internal\GdDecoder;
use Componenta\Image\Processing\Internal\GdEncoder;
use Componenta\Image\Processing\Internal\GdImagePreparer;
use Componenta\Image\Processing\Internal\ImageFormat;
use Componenta\Image\Processing\Internal\SourceInspector;

/** GD-backed processing of static raster image bytes. */
final class GdProcessor
{
    private function __construct() {}

    /** @param list<string> $allowed */
    public static function supports(string $source, array $allowed, string $target): bool
    {
        $source = MimeTypeAliases::normalize($source);
        $sourceFormat = ImageFormat::tryFrom($source);
        $targetFormat = ImageFormat::tryFrom($target);
        return $sourceFormat !== null && $targetFormat !== null
            && in_array($source, $allowed, true)
            && GdCapabilities::supports($sourceFormat, $targetFormat);
    }

    /** @throws ImageProcessingException */
    public static function process(
        string $raw,
        ImageProcessingOptions $options,
        ImageProcessingLimits $limits = new ImageProcessingLimits(),
    ): string {
        $source = SourceInspector::inspect($raw, $options, $limits);
        $image = GdDecoder::decode($raw, $source);
        if ($source->orientation !== 1) {
            $image = GdImagePreparer::orientJpeg($image, $source->orientation);
        }
        $image = GdImagePreparer::prepare($image, $source, ImageFormat::from($options->targetMimeType));
        return GdEncoder::encode($image, $options, $limits);
    }
}
