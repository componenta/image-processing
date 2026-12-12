<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

use Componenta\Stdlib\Exception\StreamExceptionInterface;
use Componenta\Stdlib\Exception\StreamPositionRestoreException;
use Componenta\Stdlib\Exception\StreamSizeLimitException;
use Componenta\Stdlib\StreamReadMode;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Throwable;

/** @internal Maps bounded reads to each image facade's exception contract. */
abstract class ImageSourceAdapter
{
    final public static function read(
        string|StreamInterface $source,
        int $maxBytes,
        StreamReadMode $mode = StreamReadMode::Auto,
    ): string {
        try {
            return ImageSourceReader::read($source, $maxBytes, $mode);
        } catch (StreamExceptionInterface|RuntimeException $error) {
            throw self::translate($error, is_string($source));
        }
    }

    private static function translate(Throwable $error, bool $stringSource = false): Throwable
    {
        if ($error instanceof StreamPositionRestoreException) {
            return static::restorationFailure(
                $error->getPrevious() ?? $error,
                $error->readFailure === null ? null : self::translate($error->readFailure),
            );
        }
        if ($error instanceof StreamSizeLimitException) {
            return static::inputFailure('Image source exceeds the input byte limit.', $stringSource ? null : $error);
        }
        if ($error instanceof StreamExceptionInterface) {
            $previous = $error->getPrevious();
            if ($previous !== null && static::isFacadeFailure($previous)) {
                return $previous;
            }

            return static::streamFailure($error->getMessage(), $previous ?? $error);
        }
        if ($error instanceof RuntimeException && !static::isFacadeFailure($error)) {
            return static::streamFailure('Unable to read image source.', $error);
        }

        return $error;
    }

    abstract protected static function isFacadeFailure(Throwable $error): bool;

    abstract protected static function inputFailure(string $message, ?Throwable $previous): Throwable;

    abstract protected static function streamFailure(string $message, Throwable $previous): Throwable;

    abstract protected static function restorationFailure(Throwable $previous, ?Throwable $readFailure): Throwable;
}
