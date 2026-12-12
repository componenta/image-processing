<?php

declare(strict_types=1);

use Componenta\Image\Processing\ImageEncodingOptionsInterface;
use Componenta\Image\Processing\ImageEncodingValidator;

test('explicit options take precedence over invalid convenience settings', function (): void {
    $explicit = new class implements ImageEncodingOptionsInterface {
        public string $targetMimeType { get => 'image/avif'; }
    };

    expect(ImageEncodingValidator::firstError(encodingOptions: $explicit))->toBeNull();
    foreach (['quality', 'compressionLevel', 'avifSpeed'] as $setting) {
        expect(ImageEncodingValidator::firstError(...[$setting => -1, 'encodingOptions' => $explicit]))
            ->toBe('Explicit encoding options cannot be combined with convenience encoding settings.');
    }
});

test('the first out-of-range setting is reported before codec conflicts', function (
    ?int $quality,
    ?int $level,
    ?int $speed,
    string $message,
): void {
    expect(ImageEncodingValidator::firstError($quality, $level, $speed))->toBe($message);
})->with([
    'quality first' => [-1, -1, -1, 'Image quality must be between 0 and 100, -1 given.'],
    'quality above maximum' => [101, null, null, 'Image quality must be between 0 and 100, 101 given.'],
    'PNG before AVIF' => [50, -1, -1, 'PNG compression level must be between 0 and 9.'],
    'PNG above maximum' => [null, 10, null, 'PNG compression level must be between 0 and 9.'],
    'AVIF before conflict' => [50, 5, -1, 'AVIF speed must be between 0 and 10.'],
    'AVIF above maximum' => [null, null, 11, 'AVIF speed must be between 0 and 10.'],
]);

test('PNG cannot use quality or AVIF speed even when the supplied value is zero', function (): void {
    $message = 'PNG compression level cannot be combined with lossy codec settings.';
    expect(ImageEncodingValidator::firstError(quality: 0, compressionLevel: 9))->toBe($message)
        ->and(ImageEncodingValidator::firstError(compressionLevel: 0, avifSpeed: 0))->toBe($message);
});

test('the inclusive bounds and compatible settings need no engine', function (): void {
    expect(ImageEncodingValidator::firstError())->toBeNull()
        ->and(ImageEncodingValidator::firstError(quality: 0, avifSpeed: 10))->toBeNull()
        ->and(ImageEncodingValidator::firstError(quality: 100, avifSpeed: 0))->toBeNull()
        ->and(ImageEncodingValidator::firstError(compressionLevel: 0))->toBeNull()
        ->and(ImageEncodingValidator::firstError(compressionLevel: 9))->toBeNull();
});
