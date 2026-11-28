<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** Encoding settings and the source-format allowlist. */
final readonly class ImageProcessingOptions
{
    /** @var list<string> */
    public array $allowedSourceMimeTypes;

    /**
     * @param array<array-key, mixed> $allowedSourceMimeTypes Canonical source MIME types.
     * @param int $quality PNG compression level (0–9) or lossy quality (0–100).
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $targetMimeType,
        array $allowedSourceMimeTypes,
        public int $quality,
        public ?int $avifSpeed = null,
    ) {
        if (!in_array($targetMimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true)) {
            throw new InvalidArgumentException('Unsupported target image format.');
        }
        if ($allowedSourceMimeTypes === [] || !array_is_list($allowedSourceMimeTypes)) {
            throw new InvalidArgumentException('Source formats must be a nonempty list.');
        }
        $snapshot = [];
        foreach ($allowedSourceMimeTypes as $mime) {
            if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/bmp'], true)) {
                throw new InvalidArgumentException('Unsupported source image format.');
            }
            // Detach reference slots held by the caller.
            $snapshot[] = $mime;
        }
        $this->allowedSourceMimeTypes = $snapshot;
        if ($quality < 0 || $quality > ($targetMimeType === 'image/png' ? 9 : 100)) {
            throw new InvalidArgumentException('Invalid image encoding quality or compression level.');
        }
        if ($avifSpeed !== null && ($targetMimeType !== 'image/avif' || $avifSpeed < 0 || $avifSpeed > 10)) {
            throw new InvalidArgumentException('AVIF speed must be between 0 and 10 and is only available for AVIF.');
        }
    }
}
