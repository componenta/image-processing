<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use Componenta\Image\Processing\Internal\ImageFormat;
use InvalidArgumentException;

/** Encoding settings, source-format policy and optional pixel geometry. */
final readonly class ImageProcessingOptions
{
    /** @var list<string> */
    public array $allowedSourceMimeTypes;

    /**
     * @param array<array-key, mixed> $allowedSourceMimeTypes Canonical source MIME types.
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $targetMimeType,
        array $allowedSourceMimeTypes,
        public ?int $quality = null,
        public ?int $compressionLevel = null,
        public ?int $avifSpeed = null,
        public bool $lossless = false,
        public ?RgbColor $jpegBackground = null,
        public ?ImageGeometryOptions $geometry = null,
    ) {
        $target = ImageFormat::tryFrom($targetMimeType);
        if ($target === null || !$target->canEncode()) {
            throw new InvalidArgumentException('Unsupported target image format.');
        }
        if ($allowedSourceMimeTypes === [] || !array_is_list($allowedSourceMimeTypes)) {
            throw new InvalidArgumentException('Source formats must be a nonempty list.');
        }
        $snapshot = [];
        foreach ($allowedSourceMimeTypes as $mime) {
            if (!is_string($mime) || ImageFormat::tryFrom($mime) === null) {
                throw new InvalidArgumentException('Unsupported source image format.');
            }
            $snapshot[] = $mime;
        }
        $this->allowedSourceMimeTypes = $snapshot;

        if ($quality !== null && ($target === ImageFormat::Png || $quality < 0 || $quality > 100)) {
            throw new InvalidArgumentException('Lossy quality must be between 0 and 100 and is not available for PNG.');
        }
        if ($compressionLevel !== null && ($target !== ImageFormat::Png || $compressionLevel < 0 || $compressionLevel > 9)) {
            throw new InvalidArgumentException('Compression level must be between 0 and 9 and is only available for PNG.');
        }
        if ($avifSpeed !== null && ($target !== ImageFormat::Avif || $avifSpeed < 0 || $avifSpeed > 10)) {
            throw new InvalidArgumentException('AVIF speed must be between 0 and 10 and is only available for AVIF.');
        }
        if ($lossless && ($target !== ImageFormat::Webp || $quality !== null)) {
            throw new InvalidArgumentException('Lossless mode is only available for WebP and cannot be combined with lossy quality.');
        }
        if ($jpegBackground !== null && $target !== ImageFormat::Jpeg) {
            throw new InvalidArgumentException('A JPEG background is only available for JPEG output.');
        }
    }
}
