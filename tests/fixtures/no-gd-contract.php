<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingExceptionInterface;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;

// Load only this library, avoiding dependencies of the test runner under php -n.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Componenta\\Image\\Processing\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

$processor = new GdProcessor();
$options = new ImageProcessingOptions('image/jxl', ['image/tiff']);
if (!$processor instanceof ImageProcessorInterface || $options->targetMimeType !== 'image/jxl'
    || $processor->supports('image/png', 'image/png')) {
    exit(1);
}
try {
    $processor->process('invalid', new ImageProcessingOptions('image/png', ['image/png']));
    exit(2);
} catch (ImageProcessingExceptionInterface) {
    echo 'OK';
}
