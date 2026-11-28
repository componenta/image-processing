<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageGeometryOptions;
use Componenta\Image\Processing\ImageCrop;
use Componenta\Image\Processing\ImageResize;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$source = $argv[1];
$target = $argv[2];
$raw = base64_decode($argv[3], true);
if ($raw === false) {
    throw new RuntimeException('Invalid fixture.');
}

$support = GdProcessor::supports($source, $target);
$geometry = match ($argv[4] ?? '') {
    'crop' => new ImageGeometryOptions(crop: new ImageCrop(0, 0, 6, 4)),
    'resize' => new ImageGeometryOptions(resize: ImageResize::exact(6, 4)),
    'identity' => new ImageGeometryOptions(resize: ImageResize::fit(100, 100)),
    default => null,
};
try {
    $result = GdProcessor::process($raw, new ImageProcessingOptions($target, [$source], quality: $target === 'image/png' ? null : 82, compressionLevel: $target === 'image/png' ? 6 : null, geometry: $geometry));
    $outcome = $result !== '' ? 'success' : 'empty';
} catch (ImageProcessingException) {
    $outcome = 'processing-error';
} catch (Throwable $error) {
    $outcome = $error::class;
}
echo json_encode([$support, $outcome], JSON_THROW_ON_ERROR);
