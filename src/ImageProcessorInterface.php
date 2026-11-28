<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use Componenta\Image\Processing\Exception\ImageProcessingExceptionInterface;

/**
 * Processing of complete, static raster image bytes without exposing engine resources.
 * Each implementation defines its own supported formats and encoding options.
 */
interface ImageProcessorInterface
{
    /**
     * Check runtime support for a concrete source/target MIME pair.
     * A positive result is not validation of bytes or optional operation settings.
     */
    public function supports(string $sourceMimeType, string $targetMimeType): bool;

    /**
     * Validate the source format, caller allowlist, encoding options and resource
     * limits independently of supports(). Apply orientation and requested geometry,
     * encode in the requested target format and return complete, nonempty bytes.
     * Do not modify the input, leak output or leave caller-owned state changed.
     * Reject unsupported features rather than silently ignoring requested operations.
     *
     * @throws ImageProcessingExceptionInterface Expected processing or capability failure.
     */
    public function process(
        string $raw,
        ImageProcessingOptions $options,
        ImageProcessingLimits $limits = new ImageProcessingLimits(),
    ): string;
}
