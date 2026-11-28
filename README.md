# Image Processing

Shared, byte-oriented GD processing for static JPEG, PNG, WebP, AVIF and BMP input. Encodes JPEG, PNG, WebP and AVIF when the native codec is available. No dependency on DI, HTTP streams, the MIME detector, compressor or converter.

## Installation

`composer require componenta/image-processing`

PHP 8.4+ with GD and EXIF extensions.

## Usage

```php
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageProcessingOptions;

$result = GdProcessor::process($bytes, new ImageProcessingOptions('image/webp', ['image/jpeg', 'image/png'], 82));
```

## API

### GdProcessor::process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string

Processes complete image bytes. The source must be on the allowlist; the signature, decoded geometry and encoded output are checked. Applies JPEG orientation, handles transparency and rejects unsupported animated or lossy-to-represent input features. Returns newly encoded bytes, never the original as a size-based fallback. Throws `Exception\ImageProcessingException` for unsupported or failed processing and limit violations.

### GdProcessor::supports(string $source, array $allowed, string $target): bool

Checks native codec and required PHP operation availability (including disabled functions) for the entire supported source/target pair, and the canonical source allowlist. This is a capability check, not a validation of image content. Source MIME aliases are accepted. Target must be canonical.

### ImageProcessingOptions

Constructor arguments:

- `targetMimeType`: canonical JPEG, PNG, WebP or AVIF MIME type.
- `allowedSourceMimeTypes`: nonempty list of canonical source MIME types (also BMP).
- `quality`: 0–100 for lossy encoders, 0–9 for PNG compression.
- `avifSpeed`: null (native default) or 0–10 for AVIF only.

Invalid options throw `InvalidArgumentException`.

### ImageProcessingLimits

Constructor arguments: `maxInputBytes` (33,554,432), `maxPixels` (16,000,000), `maxWidth` (8192), `maxHeight` (8192), `maxOutputBytes` (67,108,864). All must be positive. Limits do not bound the native codec's full memory or CPU use.

### MimeTypeAliases::normalize(string $mimeType): string

Normalizes recognized aliases and ASCII case/edge spaces. This is not general MIME validation.

Classes under `Internal` are not supported public API. File and stream acquisition, operation-specific options and error translation belong to callers.

## Processing limitations

- The library re-encodes pixels using GD; original metadata, ICC profiles, HDR, and original bit depth are not guaranteed to be preserved. It is not a color-management or full format-validation library.
- PNG-to-PNG processing rejects 16-bit input. Conversion of 16-bit PNG without a color key reduces precision; 16-bit color-key transparency is unsupported.
- GD can round PNG alpha by one 8-bit sample value; AVIF alpha precision depends on native encoder quality. Alpha preservation for 32-bit BMP is not guaranteed.
- JPEG input orientation is taken from its Exif attribute segment; duplicate Exif segments and ambiguous or malformed IFD0 orientation entries are rejected, but unrelated APP1 metadata is allowed. JPEG output composites transparency onto white. Ambiguous reconstruction data, including duplicate or misplaced WebP alpha chunks, is rejected.
- Byte and geometry limits do not bound total native memory or processing time. For untrusted uploads, apply independent process-level limits and isolation.

For long-lived workers, use a GD build with the [AVIF encoding memory leak fix](https://github.com/libgd/libgd/pull/832), or isolate AVIF encoding in bounded-lifetime processes.

## Development

`composer check` runs Pest and PHPStan; `composer bench` runs PHPBench. CI targets PHP 8.4 and 8.5.

MIT license.
