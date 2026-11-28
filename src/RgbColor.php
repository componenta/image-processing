<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** An opaque eight-bit RGB color. */
final readonly class RgbColor
{
    /** @var int<0, 255> */
    public int $red;
    /** @var int<0, 255> */
    public int $green;
    /** @var int<0, 255> */
    public int $blue;

    /** @throws InvalidArgumentException */
    public function __construct(int $red, int $green, int $blue)
    {
        if ($red < 0 || $red > 255 || $green < 0 || $green > 255 || $blue < 0 || $blue > 255) {
            throw new InvalidArgumentException('RGB channels must be between 0 and 255.');
        }
        $this->red = $red;
        $this->green = $green;
        $this->blue = $blue;
    }
}
