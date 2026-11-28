<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageProcessingLimits;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\MimeTypeAliases;

function processingPng(): string
{
    $image = imagecreatetruecolor(12, 8);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    $transparent = imagecolorallocatealpha($image, 255, 0, 0, 127);
    imagefill($image, 0, 0, $transparent);
    imagefilledrectangle($image, 4, 2, 8, 5, imagecolorallocate($image, 10, 20, 30));
    ob_start();
    try {
        imagepng($image);
        return (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

test('normalizes image MIME aliases', function (string $input, string $expected): void {
    expect(MimeTypeAliases::normalize($input))->toBe($expected);
})->with([[' IMAGE/PJPEG ', 'image/jpeg'], ['image/x-png', 'image/png'], ['image/x-ms-bmp', 'image/bmp'], ['image/webp', 'image/webp']]);

test('supports only available source and target pairs independently of caller policy', function (): void {
    expect(GdProcessor::supports('image/x-png', 'image/png'))->toBeTrue()
        ->and(GdProcessor::supports('image/gif', 'image/png'))->toBeFalse()
        ->and(GdProcessor::supports('image/png', 'image/gif'))->toBeFalse();
});

test('encodes allowed static bytes into the requested format', function (string $target, int $quality): void {
    if (!GdProcessor::supports('image/png', $target)) {
        $this->markTestSkipped('Native target codec unavailable.');
    }
    $result = GdProcessor::process(processingPng(), new ImageProcessingOptions($target, ['image/png'], quality: $target === 'image/png' ? null : $quality, compressionLevel: $target === 'image/png' ? $quality : null));
    $info = getimagesizefromstring($result);
    expect($info[0])->toBe(12)->and($info[1])->toBe(8)->and($info['mime'])->toBe($target);
})->with([['image/png', 6], ['image/jpeg', 82], ['image/webp', 80], ['image/avif', 80]]);

test('preserves PNG transparency and flattens JPEG transparency on white', function (): void {
    $source = processingPng();
    $png = imagecreatefromstring(GdProcessor::process($source, new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 6)));
    expect((imagecolorat($png, 0, 0) >> 24) & 127)->toBe(127);
    $jpeg = imagecreatefromstring(GdProcessor::process($source, new ImageProcessingOptions('image/jpeg', ['image/png'], 100)));
    $color = imagecolorsforindex($jpeg, imagecolorat($jpeg, 0, 0));
    expect($color['red'])->toBeGreaterThan(200)->and($color['green'])->toBeGreaterThan(200)->and($color['blue'])->toBeGreaterThan(200);
});

test('rejects invalid source and mismatched allowlist', function (): void {
    expect(fn() => GdProcessor::process('invalid', new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 6)))->toThrow(ImageProcessingException::class);
    expect(fn() => GdProcessor::process(processingPng(), new ImageProcessingOptions('image/png', ['image/jpeg'], compressionLevel: 6)))->toThrow(ImageProcessingException::class);
});

test('enforces independent input geometry and output bounds', function (ImageProcessingLimits $limits): void {
    expect(fn() => GdProcessor::process(processingPng(), new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 6), $limits))
        ->toThrow(ImageProcessingException::class);
})->with([
    fn() => new ImageProcessingLimits(maxInputBytes: 1),
    fn() => new ImageProcessingLimits(maxWidth: 11),
    fn() => new ImageProcessingLimits(maxHeight: 7),
    fn() => new ImageProcessingLimits(maxPixels: 95),
    fn() => new ImageProcessingLimits(maxOutputBytes: 1),
]);

test('does not leak output or replace the caller error handler', function (): void {
    $handler = static fn(): bool => true;
    set_error_handler($handler);
    ob_start();
    try {
        echo 'parent';
        $level = ob_get_level();
        $options = new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 6);
        $raw = processingPng();
        GdProcessor::process($raw, $options);
        expect(fn() => GdProcessor::process($raw, $options, new ImageProcessingLimits(maxOutputBytes: 1)))->toThrow(ImageProcessingException::class);
        expect(ob_get_level())->toBe($level)->and(ob_get_contents())->toBe('parent');
        $installed = set_error_handler(static fn(): bool => true);
        restore_error_handler();
        expect($installed)->toBe($handler);
    } finally {
        ob_end_clean();
        restore_error_handler();
    }
});

test('rejects invalid settings and limits', function (): void {
    expect(fn() => new ImageProcessingOptions('image/gif', ['image/png'], 1))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/png', [], compressionLevel: 1))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 10))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/jpeg', ['image/png'], 101))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/png', ['image/png'], compressionLevel: 6, avifSpeed: 1))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/avif', ['image/png'], quality: 80, avifSpeed: 11))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/png', ['image/gif'], compressionLevel: 6))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingLimits(maxPixels: 0))->toThrow(InvalidArgumentException::class);
});

test('detaches allowed source MIME type references from the caller', function (): void {
    $mime = 'image/png';
    $allowed = [&$mime];
    $options = new ImageProcessingOptions('image/jpeg', $allowed, 82);
    $mime = 'image/gif';
    expect($options->allowedSourceMimeTypes)->toBe(['image/png']);
    expect(fn() => new ImageProcessingOptions('image/jpeg', ['bad' => 'image/png'], 82))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/jpeg', [42], 82))->toThrow(InvalidArgumentException::class);
});
