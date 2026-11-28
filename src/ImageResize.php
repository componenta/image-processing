<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/** Explicit resize semantics and dimensions, measured in pixels. */
final readonly class ImageResize
{
    private function __construct(
        public int $width,
        public int $height,
        public ImageResizeMode $mode,
        public bool $allowUpscale,
    ) {
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException('Resize dimensions must be positive.');
        }
    }

    /** @throws InvalidArgumentException */
    public static function fit(int $maxWidth, int $maxHeight, bool $allowUpscale = false): self
    {
        return new self($maxWidth, $maxHeight, ImageResizeMode::Fit, $allowUpscale);
    }

    /** @throws InvalidArgumentException */
    public static function exact(int $width, int $height, bool $allowUpscale = true): self
    {
        return new self($width, $height, ImageResizeMode::Exact, $allowUpscale);
    }

    /** @throws InvalidArgumentException */
    public static function cover(int $width, int $height, bool $allowUpscale = false): self
    {
        return new self($width, $height, ImageResizeMode::Cover, $allowUpscale);
    }
}
