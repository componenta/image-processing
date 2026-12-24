# Image Processing

Engine-independent contracts and immutable values for processing complete static raster image bytes. No native imaging extension or codec is required by this package. Install [componenta/gd-image-processor](https://github.com/componenta/gd-image-processor) for the GD implementation, or provide another processor.

## Installation

`composer require componenta/image-processing`

PHP 8.4 or newer.

## API

### ImageProcessorInterface

- `supports(string $sourceMimeType, string $targetMimeType): bool` — runtime availability of a concrete format pair without reading image bytes. It does not validate the bytes or optional settings.
- `process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string` — verifies the input, source policy, native support and limits, applies orientation and requested geometry, and returns complete, nonempty bytes in the requested format. Expected failures implement `Exception\ImageProcessingExceptionInterface`. An implementation must reject unsupported options, not silently ignore them. Do not expose native handles or modify caller-owned state.

### ImageProcessorRunner

Facades can use the static helper to check normalized source MIME types against an allowlist and process bytes with an injected engine. Processing forwards the supplied options and limits and rejects empty or oversized output. An ImageProcessingException keeps the original expected processor failure as its previous exception when the engine supplied one.

### ImageProcessingOptions

`new ImageProcessingOptions(string|ImageEncodingOptionsInterface $encoding, array $allowedSourceMimeTypes, ?ImageGeometryOptions $geometry = null)`.

The first argument is a canonical concrete target MIME type (engine defaults), or an immutable encoding configuration providing that type. The source allowlist is nonempty and is snapshotted without retaining reference slots. MIME types must be lowercase concrete names without known aliases (for example `image/jpeg`, not `image/jpg` or `image/pjpeg`). Unknown concrete names are accepted; there is no codec list. Read-only properties: targetMimeType, encodingOptions, allowedSourceMimeTypes, geometry.

### ImageEncodingOptionsInterface

Read-only string property `targetMimeType`. Implementations must keep their target and settings stable for their lifetime. A processor verifies whether it understands the options.

### ImageEncodingValidator

`ImageEncodingValidator::firstError($quality, $compressionLevel, $avifSpeed, $encodingOptions)`
returns the first diagnostic or `null`. It checks explicit options against convenience settings,
then quality (0–100), PNG level (0–9), AVIF speed (0–10), and finally conflicts between
PNG and lossy settings. The calling facade chooses its exception type. This check needs no GD.

`defaultError($targetMimeType, $value)` checks the default quality for JPEG, WebP and AVIF
or the default PNG compression level. After `firstError()`, call
`targetError($targetMimeType, $quality, $compressionLevel, $avifSpeed)` to check which
settings the target accepts. Both methods expect canonical MIME types and return `null`
for other formats. Custom codecs validate their own options.

### Geometry

`ImageGeometryOptions(?ImageCrop $crop = null, ?ImageResize $resize = null)` requires at least one operation. Crop is applied after orientation and before resize. Crop coordinates must be within the oriented image.

| Constructor or method | Semantics |
|---|---|
| `new ImageCrop(int $x, int $y, int $width, int $height)` | Nonnegative origin and positive dimensions in pixels |
| `ImageResize::fit(int $maxWidth, int $maxHeight, bool $allowUpscale = false): self` | Fit inside bounds, preserve aspect ratio to nearest pixel |
| `ImageResize::exact(int $width, int $height, bool $allowUpscale = true): self` | Exact dimensions, may stretch |
| `ImageResize::cover(int $width, int $height, bool $allowUpscale = false): self` | Center crop and exact dimensions |

When upscaling is disallowed, exact/cover must reject an enlargement; fit does not enlarge. Invalid construction arguments throw InvalidArgumentException. A processor checks all applicable limits before allocating or operating on the relevant geometry.

### ImageProcessingLimits

Positive integer constructor arguments: maxInputBytes (33554432), maxPixels (16000000), maxWidth (8192), maxHeight (8192), maxOutputBytes (67108864). Limits apply to the source, oriented source and final geometry, including shrinking. These are not hard bounds on total native memory or execution time.

### RgbColor

`new RgbColor(int $red, int $green, int $blue)` — each channel is 0–255.

### MimeTypeAliases::normalize(string $mimeType): string

Normalizes known image MIME aliases and horizontal edge whitespace/case. It is not a codec list or general MIME validator.

## Extension

Implement ImageProcessorInterface and, if needed, ImageEncodingOptionsInterface. Use concrete exception classes implementing ImageProcessingExceptionInterface; the package provides ImageProcessingException as a ready-to-use RuntimeException. No global registry, native engine dependencies or closed format enum exist in this package. Applications choose implementations explicitly. For example, a future JPEG XL implementation may accept:

```php
$options = new ImageProcessingOptions('image/jxl', ['image/tiff']);
$result = $processor->process($bytes, $options);
```

The example describes the contract, not bundled support for JPEG XL or TIFF. See the implementation package for its supported formats and operational limitations.

## Development

`composer check` runs Pest and PHPStan on PHP 8.4/8.5. The contract suite runs without GD and EXIF.

Image Compressor and Image Converter share the tools under `benchmarks`. `check-rss.php` compares runtime and peak memory with reference samples. `check-worker-memory.php` compares worker memory growth against a native GD run. Both exit with 0 for a pass, 1 for a regression and 2 for invalid input. The tools are outside the library autoloader.
