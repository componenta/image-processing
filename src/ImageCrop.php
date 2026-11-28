<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** Rectangle in the visually oriented source image, before resizing. */
final readonly class ImageCrop
{
    /** @throws InvalidArgumentException */
    public function __construct(
        public int $x,
        public int $y,
        public int $width,
        public int $height,
    ) {
        if ($x < 0 || $y < 0 || $width < 1 || $height < 1) {
            throw new InvalidArgumentException('Crop coordinates must be nonnegative and dimensions must be positive.');
        }
    }
}
