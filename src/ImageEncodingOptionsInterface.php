<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

/**
 * Immutable encoding configuration owned by a format or processor implementation.
 * Implementations must keep the target MIME type and their settings stable for
 * the lifetime of the object. Processors reject options they do not understand.
 */
interface ImageEncodingOptionsInterface
{
    /** Canonical, concrete image MIME type, without parameters. */
    public string $targetMimeType { get; }
}
