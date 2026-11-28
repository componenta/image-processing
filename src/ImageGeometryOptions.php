<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** Crop first (after orientation), then resize within the same decoding pass. */
final readonly class ImageGeometryOptions
{
    /** @throws InvalidArgumentException */
    public function __construct(
        public ?ImageCrop $crop = null,
        public ?ImageResize $resize = null,
    ) {
        if ($crop === null && $resize === null) {
            throw new InvalidArgumentException('At least one geometry operation is required.');
        }
    }
}
