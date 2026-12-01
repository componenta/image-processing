<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Internal;

use Componenta\Stdlib\Exception\StreamExceptionInterface;
use Componenta\Stdlib\Exception\StreamSizeLimitException;
use Componenta\Stdlib\StreamReader;
use Componenta\Stdlib\StreamReadMode;
use Psr\Http\Message\StreamInterface;

/** @internal Acquires bounded bytes for facades that depend on the PSR-7 stream reader. */
final class ImageSourceReader
{
    private function __construct() {}

    /** @throws StreamExceptionInterface */
    public static function read(string|StreamInterface $source, int $maxBytes, StreamReadMode $mode): string
    {
        if ($source instanceof StreamInterface) {
            return StreamReader::read($source, $maxBytes, $mode);
        }
        if (strlen($source) > $maxBytes) {
            throw new StreamSizeLimitException($maxBytes);
        }

        return $source;
    }
}
