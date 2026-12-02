<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

use Componenta\Detector\Ext;
use Componenta\Detector\MimeMap;
use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\MimeTypeAliases;
use Componenta\Mime\MimeType;

/** @internal Shared by the image facades, which supply the MIME catalog dependency. */
final class ImageResultMetadata
{
    private function __construct() {}

    /**
     * @return array{string, string} Normalized MIME type and extension.
     * @throws ImageProcessingException
     */
    public static function validate(string $mimeType, string $extension): array
    {
        $mime = MimeType::tryCreate($mimeType);
        $ext = Ext::tryCreate($extension);
        if ($mime === null || !$mime->isImage() || str_contains($mimeType, ';')
            || !$mime->parameters->isEmpty() || $ext === null || str_starts_with($extension, '.')) {
            throw new ImageProcessingException('Invalid image result metadata or empty content.');
        }

        $extensions = MimeMap::getDefaultMap()[MimeTypeAliases::normalize($mime->value)] ?? [];
        if ($extensions !== [] && !in_array($ext->value, $extensions, true)) {
            throw new ImageProcessingException('Image result extension does not match its MIME type.');
        }

        return [$mime->value, $ext->value];
    }
}
