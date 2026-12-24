# Обработка изображений

Независимые от движка контракты и неизменяемые объекты для обработки полных байтов статических растровых изображений. Пакет не требует нативных расширений обработки изображений. Реализация GD находится в [componenta/gd-image-processor](https://github.com/componenta/gd-image-processor); можно подключать другие процессоры.

## Установка

`composer require componenta/image-processing`

PHP 8.4 и новее.

## Публичный API

### ImageProcessorInterface

- `supports(string $sourceMimeType, string $targetMimeType): bool` — проверяет доступность пары форматов без чтения байтов. Не проверяет содержимое или дополнительные настройки.
- `process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string` — проверяет входные данные, список разрешённых источников, возможности реализации и ограничения, учитывает ориентацию, выполняет запрошенные геометрические операции и возвращает полные непустые байты целевого формата. Ожидаемые ошибки реализуют `Exception\ImageProcessingExceptionInterface`. Неподдерживаемые настройки должны отклоняться, а не игнорироваться. Нативные ресурсы не раскрываются; состояние вызывающей стороны не изменяется.

### ImageProcessingOptions

`new ImageProcessingOptions(string|ImageEncodingOptionsInterface $encoding, array $allowedSourceMimeTypes, ?ImageGeometryOptions $geometry = null)`.

Первый аргумент — канонический конкретный MIME-тип назначения (настройки по умолчанию) или неизменяемые настройки кодирования, определяющие этот тип. Непустой список источников копируется без сохранения ссылок вызывающей стороны. MIME-типы проверяются синтаксически, а не по списку кодеков. Неизменяемые свойства: targetMimeType, encodingOptions, allowedSourceMimeTypes, geometry.

### ImageEncodingOptionsInterface

Строковое свойство `targetMimeType` доступно только для чтения. Реализации обязаны сохранять формат и настройки неизменными. Процессор проверяет, поддерживает ли он переданную конфигурацию.

### ImageEncodingValidator

`ImageEncodingValidator::firstError($quality, $compressionLevel, $avifSpeed, $encodingOptions)`
возвращает сообщение о первой ошибке или `null`. Метод проверяет сочетание явных опций
с отдельными параметрами, затем качество (0–100), уровень сжатия PNG (0–9), скорость AVIF (0–10)
и совместимость параметров. Тип исключения выбирает фасад. GD для проверки не требуется.

`defaultError($targetMimeType, $value)` проверяет качество по умолчанию для JPEG, WebP и AVIF
или уровень сжатия PNG по умолчанию. После `firstError()` вызовите
`targetError($targetMimeType, $quality, $compressionLevel, $avifSpeed)`, чтобы проверить
совместимость параметров с целевым форматом. Оба метода принимают канонические MIME-типы
и возвращают `null` для остальных форматов. Пользовательские кодеки проверяют свои опции сами.

### Геометрия

`ImageGeometryOptions(?ImageCrop $crop = null, ?ImageResize $resize = null)` требует хотя бы одну операцию. Обрезка выполняется после учёта ориентации и до масштабирования. Прямоугольник должен находиться внутри ориентированного изображения.

| Конструктор или метод | Назначение |
|---|---|
| `new ImageCrop(int $x, int $y, int $width, int $height)` | Неотрицательные координаты и положительные размеры в пикселях |
| `ImageResize::fit(int $maxWidth, int $maxHeight, bool $allowUpscale = false): self` | Вписывание с сохранением пропорций и округлением до ближайшего пикселя |
| `ImageResize::exact(int $width, int $height, bool $allowUpscale = true): self` | Точные размеры, возможно изменение пропорций |
| `ImageResize::cover(int $width, int $height, bool $allowUpscale = false): self` | Центральная обрезка и точные размеры |

При запрете увеличения exact/cover отклоняют запрос на увеличение, fit не увеличивает изображение. Некорректные аргументы вызывают InvalidArgumentException. Процессор обязан проверить применимые ограничения до выделения памяти и обработки соответствующей геометрии.

### ImageProcessingLimits

Положительные целочисленные аргументы: maxInputBytes (33554432), maxPixels (16000000), maxWidth (8192), maxHeight (8192), maxOutputBytes (67108864). Ограничения действуют для исходной, ориентированной и результирующей геометрии, включая уменьшение. Не являются жёсткими пределами всей нативной памяти или времени работы.

### RgbColor

`new RgbColor(int $red, int $green, int $blue)` — каждый канал от 0 до 255.

### MimeTypeAliases::normalize(string $mimeType): string

Нормализует известные псевдонимы MIME, регистр и краевые горизонтальные пробелы. Не определяет перечень поддерживаемых кодеков и не является универсальным валидатором MIME.

## Расширение

Реализуйте ImageProcessorInterface и при необходимости ImageEncodingOptionsInterface. Ожидаемые исключения должны реализовывать ImageProcessingExceptionInterface; предусмотрен готовый класс ImageProcessingException. В пакете нет глобального реестра, нативного движка и закрытого перечня форматов. Приложение выбирает процессор явно. Например, будущий процессор JPEG XL сможет использовать:

```php
$options = new ImageProcessingOptions('image/jxl', ['image/tiff']);
$result = $processor->process($bytes, $options);
```

Это пример контракта, а не встроенная поддержка JPEG XL или TIFF. Поддерживаемые форматы и эксплуатационные ограничения определяет документация конкретного процессора.

## Разработка

`composer check` — Pest и PHPStan на PHP 8.4/8.5. Тесты контракта выполняются без GD и EXIF.

Сценарии измерения памяти в Image Compressor и Image Converter используют общие инструменты из каталога `benchmarks`. `check-rss.php` сравнивает время и пиковое потребление памяти с контрольными измерениями. `check-worker-memory.php` сравнивает рост памяти рабочего процесса с ростом памяти при прямом вызове GD. Оба инструмента возвращают 0 при успешной проверке, 1 при регрессии и 2 при некорректных данных. Они не входят в автозагрузку библиотеки.

В `ImageProcessingOptions` используются канонические MIME-типы: `image/jpeg`, а не `image/jpg` или `image/pjpeg`; `image/png`, а не `image/x-png`. Неизвестные конкретные MIME-типы по-прежнему допустимы.
