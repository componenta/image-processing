<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use InvalidArgumentException;

/**
 * Engine-independent source policy, destination and optional pixel geometry.
 * The encoding object, when supplied, must satisfy its immutable value contract.
 */
final readonly class ImageProcessingOptions
{
    public string $targetMimeType;
    /** Null selects the processor's default settings for the target format. */
    public ?ImageEncodingOptionsInterface $encodingOptions;
    /** @var list<string> */
    public array $allowedSourceMimeTypes;

    /**
     * @param string|ImageEncodingOptionsInterface $encoding Canonical target MIME type (defaults), or explicit encoding options.
     * @param array<array-key, mixed> $allowedSourceMimeTypes Nonempty list of canonical source MIME types.
     * @throws InvalidArgumentException
     */
    public function __construct(
        string|ImageEncodingOptionsInterface $encoding,
        array $allowedSourceMimeTypes,
        public ?ImageGeometryOptions $geometry = null,
    ) {
        $target = is_string($encoding) ? $encoding : $encoding->targetMimeType;
        if (!self::isConcreteImageMimeType($target)) {
            throw new InvalidArgumentException('Target must be a canonical, concrete image MIME type without parameters.');
        }
        if ($allowedSourceMimeTypes === [] || !array_is_list($allowedSourceMimeTypes)) {
            throw new InvalidArgumentException('Source formats must be a nonempty list.');
        }
        $snapshot = [];
        foreach ($allowedSourceMimeTypes as $mime) {
            if (!is_string($mime) || !self::isConcreteImageMimeType($mime)) {
                throw new InvalidArgumentException('Source formats must be canonical, concrete image MIME types without parameters.');
            }
            $snapshot[] = $mime;
        }

        $this->targetMimeType = $target;
        $this->encodingOptions = is_string($encoding) ? null : $encoding;
        $this->allowedSourceMimeTypes = $snapshot;
    }

    private static function isConcreteImageMimeType(string $mime): bool
    {
        // Reject known aliases in canonical processing policies, while accepting unregistered formats.
        return MimeTypeAliases::normalize($mime) === $mime
            && preg_match('/\Aimage\/[a-z0-9][a-z0-9!#$&^_.+-]{0,126}\z/D', $mime) === 1;
    }
}
