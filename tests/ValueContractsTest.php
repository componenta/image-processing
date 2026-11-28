<?php

declare(strict_types=1);

use Componenta\Image\Processing\ImageCrop;
use Componenta\Image\Processing\ImageGeometryOptions;
use Componenta\Image\Processing\ImageProcessingLimits;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageResize;
use Componenta\Image\Processing\ImageResizeMode;
use Componenta\Image\Processing\MimeTypeAliases;
use Componenta\Image\Processing\RgbColor;

test('detaches the source allowlist from caller references and rejects malformed lists', function (): void {
    $mime = 'image/tiff';
    $allowed = [&$mime];
    $options = new ImageProcessingOptions('image/jxl', $allowed);
    $mime = 'image/png';
    expect($options->allowedSourceMimeTypes)->toBe(['image/tiff']);
    foreach ([[], ['bad' => 'image/png'], [42]] as $invalid) {
        expect(fn() => new ImageProcessingOptions('image/jxl', $invalid))->toThrow(InvalidArgumentException::class);
    }
});

test('all resource limits are positive and defaults are independent of the engine', function (): void {
    $limits = new ImageProcessingLimits();
    expect($limits->maxInputBytes)->toBe(33554432)
        ->and($limits->maxPixels)->toBe(16000000)
        ->and($limits->maxWidth)->toBe(8192)
        ->and($limits->maxHeight)->toBe(8192)
        ->and($limits->maxOutputBytes)->toBe(67108864);
    foreach (['maxInputBytes', 'maxPixels', 'maxWidth', 'maxHeight', 'maxOutputBytes'] as $name) {
        expect(fn() => new ImageProcessingLimits(...[$name => 0]))->toThrow(InvalidArgumentException::class);
        expect(fn() => new ImageProcessingLimits(...[$name => -1]))->toThrow(InvalidArgumentException::class);
    }
});

test('generic geometry values retain explicit operation semantics', function (): void {
    $fit = ImageResize::fit(300, 200);
    $exact = ImageResize::exact(300, 200);
    $cover = ImageResize::cover(300, 200);
    expect($fit->mode)->toBe(ImageResizeMode::Fit)
        ->and($exact->mode)->toBe(ImageResizeMode::Exact)
        ->and($cover->mode)->toBe(ImageResizeMode::Cover)
        ->and($fit->allowUpscale)->toBeFalse()
        ->and($exact->allowUpscale)->toBeTrue()
        ->and($cover->allowUpscale)->toBeFalse();
    $crop = new ImageCrop(1, 2, 3, 4);
    $geometry = new ImageGeometryOptions(crop: $crop, resize: $cover);
    $options = new ImageProcessingOptions('image/jxl', ['image/tiff'], geometry: $geometry);
    expect($options->geometry)->toBe($geometry)
        ->and($geometry->crop)->toBe($crop)
        ->and($geometry->resize)->toBe($cover);
});

test('generic geometry and colors reject invalid values', function (): void {
    foreach ([
        fn() => new ImageCrop(-1, 0, 1, 1),
        fn() => new ImageCrop(0, -1, 1, 1),
        fn() => new ImageCrop(0, 0, 0, 1),
        fn() => new ImageCrop(0, 0, 1, 0),
        fn() => ImageResize::fit(0, 1),
        fn() => ImageResize::exact(1, 0),
        fn() => ImageResize::cover(-1, 1),
        fn() => new ImageGeometryOptions(),
        fn() => new RgbColor(-1, 0, 0),
        fn() => new RgbColor(0, 256, 0),
        fn() => new RgbColor(0, 0, 256),
    ] as $invalid) {
        expect($invalid)->toThrow(InvalidArgumentException::class);
    }
    $color = new RgbColor(0, 128, 255);
    expect([$color->red, $color->green, $color->blue])->toBe([0, 128, 255]);
});

test('normalizes known MIME aliases without restricting new formats', function (string $input, string $expected): void {
    expect(MimeTypeAliases::normalize($input))->toBe($expected);
})->with([
    [' IMAGE/PJPEG ', 'image/jpeg'],
    [' IMAGE/JPG ', 'image/jpeg'],
    ['image/x-png', 'image/png'],
    ['image/x-ms-bmp', 'image/bmp'],
    ['image/webp', 'image/webp'],
    ['IMAGE/JXL', 'image/jxl'],
]);

test('canonical processing policies reject known aliases in both source and target', function (string $alias): void {
    expect(fn() => new ImageProcessingOptions($alias, ['image/png']))->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/webp', [$alias]))->toThrow(InvalidArgumentException::class);
    $encoding = new class($alias) implements \Componenta\Image\Processing\ImageEncodingOptionsInterface {
        public function __construct(public readonly string $targetMimeType) {}
    };
    expect(fn() => new ImageProcessingOptions($encoding, ['image/png']))->toThrow(InvalidArgumentException::class);
})->with(['image/jpg', 'image/pjpeg', 'image/x-png', 'image/x-ms-bmp']);
