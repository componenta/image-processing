# Обработка изображений

Расширяемая библиотека обработки статических растровых изображений для PHP. Общий контракт процессора не зависит от форматов и движков. Встроенная реализация GD читает JPEG, PNG, WebP, AVIF и BMP и записывает JPEG, PNG, WebP и AVIF при наличии соответствующих нативных кодеков.

## Установка

`composer require componenta/image-processing`

PHP 8.4+. Для встроенного процессора необходимо расширение GD; обработка входного JPEG требует также EXIF. Другие реализации могут использовать пакет без этих расширений.

## Использование

```php
use Componenta\Image\Processing\GdEncodingOptions;
use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageGeometryOptions;
use Componenta\Image\Processing\ImageProcessingOptions;
use Componenta\Image\Processing\ImageProcessorInterface;
use Componenta\Image\Processing\ImageResize;

$processor = new GdProcessor(); // реализует ImageProcessorInterface

$result = $processor->process($bytes, new ImageProcessingOptions(
    encoding: new GdEncodingOptions('image/webp', quality: 82),
    allowedSourceMimeTypes: ['image/jpeg', 'image/png'],
    geometry: new ImageGeometryOptions(resize: ImageResize::fit(1200, 1200)),
));
```

Для настроек кодирования по умолчанию достаточно передать MIME-тип:

```php
$options = new ImageProcessingOptions('image/webp', ['image/jpeg', 'image/png']);
$result = $processor->process($bytes, $options);
```

## Публичный API

### ImageProcessorInterface

`supports(string $sourceMimeType, string $targetMimeType): bool` проверяет доступность пары форматов без чтения данных. Не проверяет содержимое, разрешённый список источников и дополнительные настройки.

`process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string` самостоятельно проверяет эти условия, учитывает ориентацию, выполняет запрошенные геометрические операции, кодирует и возвращает непустые байты изображения. Исключения при недоступной операции, ошибке обработки или превышении ограничений реализуют `ImageProcessingExceptionInterface`. Нативные ресурсы и изменяемое состояние вызывающей стороны не раскрываются. Неподдерживаемые операции должны отклоняться, а не молча игнорироваться.

### ImageProcessingOptions

`new ImageProcessingOptions(string|ImageEncodingOptionsInterface $encoding, array $allowedSourceMimeTypes, ?ImageGeometryOptions $geometry = null)`.

Первый аргумент — канонический MIME-тип назначения (настройки по умолчанию) либо неизменяемые настройки кодирования конкретной реализации. MIME-тип назначения извлекается из этого аргумента, повторно передавать его не требуется. Список источников должен быть непустым и содержать канонические конкретные MIME-типы изображений. Проверяется синтаксис идентификаторов, а не принадлежность к фиксированному набору кодеков. Неизменяемые свойства: targetMimeType, encodingOptions (null для настроек по умолчанию), allowedSourceMimeTypes, geometry.

### ImageEncodingOptionsInterface

Предоставляет доступное только для чтения строковое свойство `targetMimeType`. Реализации обязаны сохранять MIME-тип и настройки неизменными на протяжении жизни объекта. Процессор проверяет, поддерживает ли он переданную конфигурацию.

### GdProcessor и GdEncodingOptions

Создайте экземпляр `GdProcessor` или внедряйте зависимость типа `ImageProcessorInterface`. Входные известные псевдонимы MIME нормализуются, выходной MIME-тип должен быть каноническим. Неподдерживаемый формат или чужая конфигурация кодирования приводят к `ImageProcessingException`.

Аргументы конструктора `GdEncodingOptions`:

| Аргумент | Назначение |
|---|---|
| targetMimeType | Канонический MIME-тип JPEG, PNG, WebP или AVIF |
| quality | Качество с потерями 0–100, по умолчанию JPEG 82, WebP/AVIF 80 |
| compressionLevel | Уровень сжатия PNG 0–9, по умолчанию 6, только для PNG |
| avifSpeed | null (нативное значение) или 0–10, только AVIF |
| lossless | false по умолчанию; true — WebP без потерь, несовместим с quality |
| jpegBackground | RgbColor для JPEG, по умолчанию белый |

Недопустимые аргументы конструкторов вызывают `InvalidArgumentException`.

### Подключение другого процессора

Реализуйте `ImageProcessorInterface` в самостоятельном пакете, определите поддерживаемые им пары MIME-типов и при необходимости собственные настройки кодирования. Например, будущий процессор TIFF или JPEG XL может принимать `new ImageProcessingOptions('image/jxl', ['image/tiff'])` без изменений общих классов. Этот пример описывает точку расширения, а не наличие готовой реализации TIFF/JPEG XL. Глобальный реестр кодеков не нужен: приложение выбирает процессор через внедрение зависимостей или собственную композицию. Набор форматов и структурные проверки GD остаются внутренней ответственностью этой реализации.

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
