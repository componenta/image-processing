<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** An opaque eight-bit RGB color. */
final readonly class RgbColor
{
    /** @throws InvalidArgumentException */
    public function __construct(
        public int $red,
        public int $green,
        public int $blue,
    ) {
        if ($red < 0 || $red > 255 || $green < 0 || $green > 255 || $blue < 0 || $blue > 255) {
            throw new InvalidArgumentException('RGB channels must be between 0 and 255.');
        }
    }
}
