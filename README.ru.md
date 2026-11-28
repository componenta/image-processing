# Обработка изображений

Обработка статических растровых изображений на GD: JPEG, PNG, WebP, AVIF и BMP на входе; JPEG, PNG, WebP и AVIF на выходе. Обрезка, масштабирование, конвертация и кодирование выполняются за один проход декодирования и кодирования. Не зависит от DI, PSR-7, детектора MIME, компрессора и конвертера.

## Установка

`composer require componenta/image-processing`

PHP 8.4+ с расширениями GD и EXIF.

## Использование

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

## Публичный API

### GdProcessor::process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string

Принимает полные байты изображения, проверяет сигнатуру, разрешённый формат, размеры, структуру и доступность кодеков. Применяет ориентацию EXIF, затем обрезку и изменение размеров, кодирует и проверяет результат. Возвращает новые байты, не изменяет исходник и не раскрывает объект GD. При ошибке обработки или превышении ограничений выбрасывает ImageProcessingException. Не возвращает оригинал по условию размера.

### GdProcessor::supports(string $sourceMimeType, string $targetMimeType): bool

Проверяет доступность пары форматов без чтения данных. Принимает известные псевдонимы входного MIME-типа, выходной MIME-тип должен быть каноническим. Не проверяет содержимое, разрешённый список источников или дополнительные настройки геометрии/кодирования. Эти условия проверяет process().

### ImageProcessingOptions

Аргументы конструктора:

| Аргумент | Назначение |
|---|---|
| targetMimeType | Канонический MIME-тип JPEG, PNG, WebP или AVIF |
| allowedSourceMimeTypes | Непустой список разрешённых канонических MIME-типов источника (включая BMP) |
| quality | Качество с потерями 0–100, по умолчанию JPEG 82, WebP/AVIF 80 |
| compressionLevel | Уровень сжатия PNG 0–9, по умолчанию 6, только для PNG |
| avifSpeed | null (нативное значение) или 0–10, только AVIF |
| lossless | false по умолчанию; true — WebP без потерь, несовместим с quality |
| jpegBackground | RgbColor для JPEG, по умолчанию белый |
| geometry | ImageGeometryOptions, по умолчанию без изменения геометрии |

Объекты неизменяемы. Недопустимые комбинации вызывают InvalidArgumentException.

### ImageGeometryOptions

Конструктор принимает необязательные ImageCrop $crop и ImageResize $resize; требуется хотя бы одна операция. Координаты обрезки относятся к уже ориентированному изображению. Обрезка выполняется до изменения размеров; cover дополнительно обрезает по центру. Исходная, ориентированная и результирующая геометрия ограничены даже при уменьшении. Невыполнимая операция вызывает ImageProcessingException.

### ImageCrop

`new ImageCrop(int $x, int $y, int $width, int $height)` — неотрицательные координаты и положительные размеры в пикселях. Прямоугольник должен находиться внутри ориентированного изображения.

### ImageResize::fit(int $maxWidth, int $maxHeight, bool $allowUpscale = false): self

Вписывает изображение в прямоугольник с сохранением пропорций и округлением до ближайшего пикселя. Увеличение по умолчанию запрещено.

### ImageResize::exact(int $width, int $height, bool $allowUpscale = true): self

Задаёт точные размеры, при необходимости изменяя пропорции. Если увеличение запрещено, запрос большего размера приводит к ошибке.

### ImageResize::cover(int $width, int $height, bool $allowUpscale = false): self

Обрезает центральную область под требуемые пропорции (округление до целых пикселей), затем задаёт точные размеры. При запрете необходимого увеличения возникает ошибка. ImageResize предоставляет неизменяемые width, height, mode (ImageResizeMode) и allowUpscale.

Некорректные аргументы конструкторов и фабрик геометрии вызывают InvalidArgumentException.

### RgbColor

`new RgbColor(int $red, int $green, int $blue)` — каждый канал от 0 до 255. Иначе InvalidArgumentException.

### ImageProcessingLimits

Аргументы конструктора: maxInputBytes (33 554 432), maxPixels (16 000 000), maxWidth (8192), maxHeight (8192), maxOutputBytes (67 108 864). Все значения положительные, иначе InvalidArgumentException.

### MimeTypeAliases::normalize(string $mimeType): string

Нормализует известные псевдонимы MIME-типов, регистр и краевые горизонтальные пробелы; не является универсальным валидатором MIME.

## Ограничения

Только статические изображения. GD перекодирует пиксели; сохранение метаданных, ICC-профилей, HDR и глубины цвета не гарантируется. PNG в PNG отклоняет 16-битный ввод; 16-битный PNG без цветового ключа конвертируется со снижением точности; 16-битный цветовой ключ не поддерживается. GD может округлять прозрачность, в том числе в WebP без потерь (без потерь относительно подготовленного растра GD, а не исходного контейнера). Прозрачность 32-битного BMP не гарантируется. Геометрические операции могут переводить индексированные изображения и цветовые ключи в полноцветный альфа-канал. При выводе JPEG прозрачность смешивается с белым или выбранным фоном. Повторные EXIF и неоднозначная ориентация IFD0 отклоняются. Неподдерживаемые преобразования основного изображения AVIF и неоднозначные блоки прозрачности WebP отклоняются.

Ограничения байтов и геометрии не ограничивают всю нативную память и время работы. Для недоверенных файлов необходимы независимые ограничения процесса и изоляция. Для долгоживущих процессов используйте сборку GD с [исправлением утечки памяти AVIF](https://github.com/libgd/libgd/pull/832) или ограничивайте время жизни процесса.

Классы Internal не относятся к публичному API. Чтение файлов и потоков и политика сохранения оригинала по размеру относятся к потребителям.

## Разработка

`composer check` — Pest и PHPStan; `composer bench` — PHPBench. CI рассчитан на PHP 8.4 и 8.5.

Лицензия MIT.
