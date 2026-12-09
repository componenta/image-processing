<?php

declare(strict_types=1);

namespace Componenta\Image\Processing;

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\Exception\ImageProcessingExceptionInterface;

/** Runs an image processor with the format and output checks used by image facades. */
final readonly class ImageProcessorRunner
{
    public function __construct(private ImageProcessorInterface $processor) {}

    /** @param list<string> $allowedSourceMimeTypes */
    public function supports(string $sourceMimeType, array $allowedSourceMimeTypes, string $targetMimeType): bool
    {
        $sourceMimeType = MimeTypeAliases::normalize($sourceMimeType);
        return in_array($sourceMimeType, $allowedSourceMimeTypes, true)
            && $this->processor->supports($sourceMimeType, $targetMimeType);
    }

    /**
     * Process acquired bytes and verify that the encoded output is nonempty and within the byte limit.
     *
     * @throws ImageProcessingException A previous exception identifies the original expected processor failure.
     */
    public function process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits): string
    {
        try {
            $encoded = $this->processor->process($raw, $options, $limits);
        } catch (ImageProcessingExceptionInterface $error) {
            throw new ImageProcessingException($error->getMessage(), previous: $error);
        }

        if ($encoded === '') {
            throw new ImageProcessingException('Image processor returned empty content.');
        }
        if (strlen($encoded) > $limits->maxOutputBytes) {
            throw new ImageProcessingException('Encoded image exceeds the output byte limit.');
        }

        return $encoded;
    }
}
