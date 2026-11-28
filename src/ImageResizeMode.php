<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

enum ImageResizeMode
{
    /** Fit inside the requested rectangle, preserving aspect ratio. */
    case Fit;
    /** Produce exactly the requested dimensions, stretching if necessary. */
    case Exact;
    /** Center-crop to the requested aspect ratio, then resize. */
    case Cover;
}
