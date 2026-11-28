<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\Exception\ImageProcessingExceptionInterface;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageEncodingOptionsInterface;
use Componenta\Image\Processing\ImageProcessingLimits;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;

/** A deliberately synthetic test format; not a real TIFF/JPEG XL implementation. */
final readonly class TestRasterEncoding implements ImageEncodingOptionsInterface
{
    public string $targetMimeType;

    public function __construct(public int $marker = 1)
    {
        $this->targetMimeType = 'image/vnd.example.raster-b';
    }
}

final class TestRasterFailure extends RuntimeException implements ImageProcessingExceptionInterface {}

final class TestRasterProcessor implements ImageProcessorInterface
{
    public function supports(string $sourceMimeType, string $targetMimeType): bool
    {
        return $sourceMimeType === 'image/vnd.example.raster-a'
            && $targetMimeType === 'image/vnd.example.raster-b';
    }

    public function process(
        string $raw,
        ImageProcessingOptions $options,
        ImageProcessingLimits $limits = new ImageProcessingLimits(),
    ): string {
        $source = 'image/vnd.example.raster-a';
        if (strlen($raw) > $limits->maxInputBytes
            || !in_array($source, $options->allowedSourceMimeTypes, true)
            || !$this->supports($source, $options->targetMimeType)
            || $options->geometry !== null
            || $raw !== "RA\x01"
            || ($options->encodingOptions !== null && !$options->encodingOptions instanceof TestRasterEncoding)
            || $limits->maxOutputBytes < 3) {
            throw new TestRasterFailure('Unsupported test raster request.');
        }
        $marker = $options->encodingOptions instanceof TestRasterEncoding
            ? $options->encodingOptions->marker
            : 1;

        return 'RB' . chr($marker);
    }
}

test('the generic request permits MIME types outside the GD format set', function (): void {
    $options = new ImageProcessingOptions('image/jxl', ['image/tiff', 'image/heic']);
    expect($options->targetMimeType)->toBe('image/jxl')
        ->and($options->allowedSourceMimeTypes)->toBe(['image/tiff', 'image/heic'])
        ->and($options->encodingOptions)->toBeNull();

    $processor = new GdProcessor();
    expect($processor)->toBeInstanceOf(ImageProcessorInterface::class);
    expect($processor->supports('image/tiff', 'image/jxl'))->toBeFalse();
    expect(fn() => $processor->process('not GD data', $options))
        ->toThrow(ImageProcessingException::class, 'Unsupported GD target image format');
});

test('a new processor and its encoding settings need no changes to the core format list', function (): void {
    $processor = new TestRasterProcessor();
    $encoding = new TestRasterEncoding(marker: 7);
    $options = new ImageProcessingOptions($encoding, ['image/vnd.example.raster-a']);
    $run = static fn(ImageProcessorInterface $engine): string => $engine->process("RA\x01", $options);

    expect($options->encodingOptions)->toBe($encoding);
    expect($options->targetMimeType)->toBe($encoding->targetMimeType);
    expect($run($processor))->toBe("RB\x07");
    expect($processor->process("RA\x01", new ImageProcessingOptions(
        'image/vnd.example.raster-b', ['image/vnd.example.raster-a'],
    )))->toBe("RB\x01");

    try {
        $processor->process("RA\x01", $options, new ImageProcessingLimits(maxOutputBytes: 2));
        throw new LogicException('Expected processing failure.');
    } catch (ImageProcessingExceptionInterface $error) {
        expect($error)->toBeInstanceOf(TestRasterFailure::class);
    }
});

test('GD rejects foreign encoding configuration even for its own target format', function (): void {
    $encoding = new class implements ImageEncodingOptionsInterface {
        public string $targetMimeType {
            get => 'image/png';
        }
    };
    $options = new ImageProcessingOptions($encoding, ['image/png']);
    expect(fn() => (new GdProcessor())->process('unused', $options))
        ->toThrow(ImageProcessingException::class, 'Encoding options are not supported');
});

test('the common options validate MIME syntax, not codec support', function (string $mime): void {
    expect(fn() => new ImageProcessingOptions($mime, ['image/png']))
        ->toThrow(InvalidArgumentException::class);
    expect(fn() => new ImageProcessingOptions('image/png', [$mime]))
        ->toThrow(InvalidArgumentException::class);
})->with(['image/*', 'text/plain', 'image/PNG', 'image/png; charset=x', 'image/png ', "image/png\n", 'image/', 'image/-invalid']);

test('the processor interface and generic options work without GD functions', function (): void {
    $script = __DIR__ . '/fixtures/no-gd-contract.php';
    $command = escapeshellarg(PHP_BINARY) . ' -n -d disable_functions=imagetypes,imagecreatefromstring ' . escapeshellarg($script);
    $output = [];
    $exit = 1;
    exec($command . ' 2>&1', $output, $exit);
    expect($exit)->toBe(0);
    expect(implode("\n", $output))->toBe('OK');
});
