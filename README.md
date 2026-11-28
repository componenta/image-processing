# Image Processing

Extensible, byte-oriented static raster image processing for PHP. The public processor contract is independent of formats and native engines. The built-in GD implementation reads JPEG, PNG, WebP, AVIF and BMP and writes JPEG, PNG, WebP and AVIF when the corresponding native codecs are available.

## Installation

`composer require componenta/image-processing`

PHP 8.4+. Using the built-in GD processor requires the GD extension; processing JPEG input also requires EXIF. Other implementations can use the package without these extensions.

## Usage

```php
use Componenta\Image\Processing\GdEncodingOptions;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageGeometryOptions;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;
use Componenta\Image\Processing\ImageResize;

$processor = new GdProcessor(); // implements ImageProcessorInterface

$result = $processor->process($bytes, new ImageProcessingOptions(
    encoding: new GdEncodingOptions('image/webp', quality: 82),
    allowedSourceMimeTypes: ['image/jpeg', 'image/png'],
    geometry: new ImageGeometryOptions(resize: ImageResize::fit(1200, 1200)),
));
```

Use a MIME string as the first argument to select the implementation's default encoding settings:

```php
$options = new ImageProcessingOptions('image/webp', ['image/jpeg', 'image/png']);
$result = $processor->process($bytes, $options);
```

## API

### ImageProcessorInterface

`supports(string $sourceMimeType, string $targetMimeType): bool` checks runtime support for a concrete source/target pair without reading image bytes. It does not validate the content, caller's allowlist or optional geometry/encoding settings.

`process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string` validates all those constraints independently, applies orientation and the requested geometry, encodes the target format and returns nonempty image bytes. Unsupported options, processing failures and limit violations implement `ImageProcessingExceptionInterface`. No native resources or caller-owned mutable state are exposed. Implementations must reject unsupported operations rather than silently ignore them.

### ImageProcessingOptions

`new ImageProcessingOptions(string|ImageEncodingOptionsInterface $encoding, array $allowedSourceMimeTypes, ?ImageGeometryOptions $geometry = null)`.

The encoding argument is either a canonical target MIME type (defaults) or an immutable implementation-specific encoding configuration. The target is derived from that argument; it is not supplied twice. The source allowlist is a nonempty list of canonical, concrete image MIME types. These identifiers are checked for syntax, not against any fixed codec list. The public read-only properties are targetMimeType, encodingOptions (null for defaults), allowedSourceMimeTypes and geometry.

### ImageEncodingOptionsInterface

Exposes a read-only `targetMimeType` string. Implementations must keep the target and settings stable for the object's lifetime. A processor validates whether it understands the supplied configuration.

### GdProcessor and GdEncodingOptions

Instantiate `GdProcessor` directly or inject it using `ImageProcessorInterface`. Its recognized source aliases are normalized; the target must be canonical. The GD processor rejects unsupported formats and foreign encoding configurations with `ImageProcessingException`.

Arguments of `GdEncodingOptions`:

| Argument | Meaning |
|---|---|
| targetMimeType | Canonical JPEG, PNG, WebP or AVIF MIME type |
| quality | Lossy quality 0–100, default JPEG 82, WebP/AVIF 80 |
| compressionLevel | PNG compression 0–9, default 6; PNG only |
| avifSpeed | Null (native default) or 0–10; AVIF only |
| lossless | Default false; true selects WebP lossless and excludes quality |
| jpegBackground | Optional RgbColor; JPEG only, default white |

Invalid construction arguments throw `InvalidArgumentException`.

### Adding a processor

Implement `ImageProcessorInterface` in an independent package, declare its own supported MIME pairs and implement its encoding options if needed. For example, a future TIFF or JPEG XL processor can accept `new ImageProcessingOptions('image/jxl', ['image/tiff'])` without changing this package's common types. This example describes the extension point, not a bundled TIFF/JPEG XL implementation. There is no global codec registry; applications select the processor through dependency injection or their own composition. The format set and structure checks of GD remain private to the GD implementation.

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
