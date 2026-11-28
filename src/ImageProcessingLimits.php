<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** Byte and geometry limits; not a hard bound on native memory or CPU. */
final readonly class ImageProcessingLimits
{
    /** @throws InvalidArgumentException */
    public function __construct(
        public int $maxInputBytes = 33554432,
        public int $maxPixels = 16000000,
        public int $maxWidth = 8192,
        public int $maxHeight = 8192,
        public int $maxOutputBytes = 67108864,
    ) {
        if ($maxInputBytes < 1 || $maxPixels < 1 || $maxWidth < 1 || $maxHeight < 1 || $maxOutputBytes < 1) {
            throw new InvalidArgumentException('Image resource limits must be positive.');
        }
    }
}
