# Image Processing

Byte-oriented static raster processing with GD. Reads JPEG, PNG, WebP, AVIF and BMP; writes JPEG, PNG, WebP and AVIF when the native codecs are available. Crop, resize, conversion and encoding share a single decode/encode pass. No dependency on DI, PSR-7, a MIME detector or the higher-level compressor/converter.

## Installation

`composer require componenta/image-processing`

PHP 8.4+ with GD and EXIF.

## Usage

```php
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageGeometryOptions;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageResize;

$result = GdProcessor::process($bytes, new ImageProcessingOptions(
    targetMimeType: 'image/webp',
    allowedSourceMimeTypes: ['image/jpeg', 'image/png'],
    quality: 82,
    geometry: new ImageGeometryOptions(resize: ImageResize::fit(1200, 1200)),
));
```

## API

### GdProcessor::process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string

Accepts complete image bytes, validates signature, source policy, dimensions, format structure and native support, applies EXIF orientation, optional crop and resize, then encodes and checks the output. Returns newly encoded bytes. Throws `ImageProcessingException` on unsupported or failed processing and resource-limit violations. Does not modify input or expose GD resources. No original-byte fallback.

### GdProcessor::supports(string $sourceMimeType, string $targetMimeType): bool

Checks runtime support for a format pair without reading image data. Recognized source MIME aliases are accepted; target must be canonical. This does not validate bytes, source allowlists or optional geometry/encoding settings. Processing enforces these independently.

### ImageProcessingOptions

Constructor arguments:

| Argument | Meaning |
|---|---|
| targetMimeType | Canonical JPEG, PNG, WebP or AVIF MIME type |
| allowedSourceMimeTypes | Nonempty list of canonical allowed source MIME types (including BMP) |
| quality | Lossy quality 0–100, default JPEG 82, WebP/AVIF 80 |
| compressionLevel | PNG compression 0–9, default 6; PNG only |
| avifSpeed | Null (native default) or 0–10; AVIF only |
| lossless | Default false; true selects WebP lossless and excludes quality |
| jpegBackground | Optional RgbColor; JPEG only, default white |
| geometry | Optional ImageGeometryOptions; no geometry change by default |

Invalid combinations throw `InvalidArgumentException`. All options are immutable.

### ImageGeometryOptions

Constructor accepts optional `ImageCrop $crop` and `ImageResize $resize`; at least one is required. Crop coordinates refer to the oriented source. Crop precedes resize; cover may additionally center-crop. Source, oriented source and final geometry must respect limits even when shrinking. Invalid crop/resize relative to the image throws `ImageProcessingException`.

### ImageCrop

`new ImageCrop(int $x, int $y, int $width, int $height)` — nonnegative origin and positive pixel dimensions. Rectangle must fit the oriented image.

### ImageResize::fit(int $maxWidth, int $maxHeight, bool $allowUpscale = false): self

Fits inside the rectangle, preserves aspect ratio to the nearest pixel, avoids enlargement by default.

### ImageResize::exact(int $width, int $height, bool $allowUpscale = true): self

Produces exact dimensions; may stretch. When enlargement is disabled, a larger requested dimension fails.

### ImageResize::cover(int $width, int $height, bool $allowUpscale = false): self

Center-crops the source rectangle to the target aspect ratio (integer pixel rounding), then produces exactly the requested size. Fails if enlargement would be required and is disabled. ImageResize exposes read-only width, height, mode (ImageResizeMode) and allowUpscale.

All geometry constructors/factories reject invalid arguments with `InvalidArgumentException`.

### RgbColor

`new RgbColor(int $red, int $green, int $blue)` — each channel is 0–255. Throws InvalidArgumentException otherwise.

### ImageProcessingLimits

Constructor arguments: maxInputBytes (33,554,432), maxPixels (16,000,000), maxWidth (8192), maxHeight (8192), maxOutputBytes (67,108,864). All must be positive. InvalidArgumentException for invalid limits.

### MimeTypeAliases::normalize(string $mimeType): string

Normalizes known image MIME aliases and case/edge horizontal whitespace; not a general MIME validator.

## Processing limitations

Static images only. GD re-encodes pixels; metadata, ICC profiles, HDR and original bit depth are not guaranteed. PNG-to-PNG rejects 16-bit input; conversion of 16-bit PNG without a color key reduces precision; 16-bit color-key transparency is unsupported. GD can round alpha, including WebP lossless (lossless relative to GD's prepared raster, not the original container). Alpha preservation for 32-bit BMP is not guaranteed. Geometry may convert indexed or color-key images to truecolor alpha. JPEG composites onto white or the selected background. Duplicate EXIF and ambiguous IFD0 orientation are rejected. Non-identity primary AVIF display transforms and ambiguous WebP alpha are rejected.

Byte and geometry limits do not bound total native memory or time. Use independent process-level limits and isolation for untrusted files. For long-lived workers use a GD build with the [AVIF memory leak fix](https://github.com/libgd/libgd/pull/832), or isolate AVIF encoding in bounded-lifetime processes.

Internal classes are not public API. Files/streams and policies such as only-if-smaller belong to callers.

## Development

`composer check` runs Pest and PHPStan; `composer bench` runs PHPBench. CI targets PHP 8.4 and 8.5.

MIT license.
