<?php

declare(strict_types=1);

use Componenta\Image\Processing\Exception\ImageProcessingException;
use Componenta\Image\Processing\ImageProcessingLimits;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;
use Componenta\Image\Processing\ImageProcessorRunner;

test('support checks normalize the source and reject formats outside the allowlist before consulting the engine', function (): void {
    $engine = $this->createMock(ImageProcessorInterface::class);
    $engine->expects($this->once())->method('supports')->with('image/jpeg', 'image/png')->willReturn(true);
    $runner = new ImageProcessorRunner($engine);

    expect($runner->supports('image/gif', ['image/jpeg'], 'image/png'))->toBeFalse()
        ->and($runner->supports('IMAGE/PJPEG', ['image/jpeg'], 'image/png'))->toBeTrue();
});

test('processing forwards bytes, options and limits and permits output exactly at the limit', function (): void {
    $options = new ImageProcessingOptions('image/png', ['image/jpeg']);
    $limits = new ImageProcessingLimits(maxOutputBytes: 3);
    $engine = $this->createMock(ImageProcessorInterface::class);
    $engine->expects($this->once())->method('process')->with(
        'raw',
        $this->identicalTo($options),
        $this->identicalTo($limits),
    )->willReturn('png');

    expect((new ImageProcessorRunner($engine))->process('raw', $options, $limits))->toBe('png');
});

test('processing rejects invalid output without attributing it to an engine exception', function (string $encoded, string $message): void {
    $engine = $this->createStub(ImageProcessorInterface::class);
    $engine->method('process')->willReturn($encoded);
    $runner = new ImageProcessorRunner($engine);
    $options = new ImageProcessingOptions('image/png', ['image/jpeg']);
    $limits = new ImageProcessingLimits(maxOutputBytes: 3);

    expect(fn() => $runner->process('raw', $options, $limits))->toThrow(
        function (ImageProcessingException $failure) use ($message): void {
            expect($failure->getMessage())->toBe($message)
                ->and($failure->getPrevious())->toBeNull();
        },
    );
})->with([
    'empty' => ['', 'Image processor returned empty content.'],
    'too large' => ['over', 'Encoded image exceeds the output byte limit.'],
]);

test('processing identifies the original expected engine failure', function (): void {
    $original = new ImageProcessingException('Engine refused the image.', previous: new RuntimeException('Native cause.'));
    $engine = $this->createStub(ImageProcessorInterface::class);
    $engine->method('process')->willThrowException($original);
    $runner = new ImageProcessorRunner($engine);

    expect(fn() => $runner->process('raw', new ImageProcessingOptions('image/png', ['image/jpeg']), new ImageProcessingLimits()))
        ->toThrow(function (ImageProcessingException $failure) use ($original): void {
            expect($failure->getMessage())->toBe('Engine refused the image.')
                ->and($failure->getPrevious())->toBe($original);
        });
});

test('an exception outside the engine failure contract propagates by identity', function (): void {
    $original = new LogicException('A broken integration.');
    $engine = $this->createStub(ImageProcessorInterface::class);
    $engine->method('process')->willThrowException($original);
    $runner = new ImageProcessorRunner($engine);

    expect(fn() => $runner->process('raw', new ImageProcessingOptions('image/png', ['image/jpeg']), new ImageProcessingLimits()))
        ->toThrow(function (LogicException $failure) use ($original): void {
            expect($failure)->toBe($original);
        });
});
