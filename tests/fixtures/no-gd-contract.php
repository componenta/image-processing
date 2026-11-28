<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\Exception\ImageProcessingExceptionInterface;
use Componenta\Image\Processing\ImageProcessingLimits;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;

spl_autoload_register(static function (string $class): void {
    $prefix = 'Componenta\\Image\\Processing\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

if (extension_loaded('gd') || extension_loaded('exif')) {
    exit(3);
}

$processor = new class implements ImageProcessorInterface {
    public function supports(string $sourceMimeType, string $targetMimeType): bool
    {
        return $sourceMimeType === 'image/vnd.example.raw-a' && $targetMimeType === 'image/vnd.example.raw-b';
    }

    public function process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string
    {
        if ($raw !== 'A' || !in_array('image/vnd.example.raw-a', $options->allowedSourceMimeTypes, true)
            || !$this->supports('image/vnd.example.raw-a', $options->targetMimeType)
            || $options->geometry !== null || $options->encodingOptions !== null) {
            throw new ImageProcessingException('Unsupported test request.');
        }

        return 'B';
    }
};

$options = new ImageProcessingOptions('image/vnd.example.raw-b', ['image/vnd.example.raw-a']);
if ($processor->process('A', $options) !== 'B') {
    exit(1);
}
try {
    $processor->process('invalid', $options);
    exit(2);
} catch (ImageProcessingExceptionInterface) {
    echo 'OK';
}
