<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

/** Canonical supported raster formats; implementation-specific details stay in GD. @internal */
enum ImageFormat: string
{
    case Jpeg = 'image/jpeg';
    case Png = 'image/png';
    case Webp = 'image/webp';
    case Avif = 'image/avif';
    case Bmp = 'image/bmp';

    public function canEncode(): bool
    {
        return $this !== self::Bmp;
    }
}
