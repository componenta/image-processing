# Обработка изображений

Общая библиотека обработки растровых изображений на GD: JPEG, PNG, WebP, AVIF и BMP на входе; JPEG, PNG, WebP и AVIF на выходе при наличии соответствующего кодека. Не зависит от контейнера, PSR-7, детектора MIME, компрессора или конвертера.

## Установка

`composer require componenta/image-processing`

PHP 8.4+ и расширения GD, EXIF.

## Публичный API

**GdProcessor::process(string $raw, ImageProcessingOptions $options, ImageProcessingLimits $limits = new ImageProcessingLimits()): string**

Принимает полные байты изображения, настройки кодирования и ограничения. Проверяет допустимый формат, сигнатуру и размеры, учитывает ориентацию JPEG и прозрачность. Отклоняет неподдерживаемую анимацию и особенности формата. Возвращает закодированные байты. При ошибке обработки выбрасывает `Exception\ImageProcessingException`. Не принимает решение о сохранении исходного изображения по его размеру.

**GdProcessor::supports(string $source, array $allowed, string $target): bool**

Проверяет доступность кодеков и присутствие формата в разрешённом списке. Не проверяет содержимое изображения. Формат назначения должен быть каноническим.

**ImageProcessingOptions**

Аргументы конструктора: `targetMimeType` — формат назначения; `allowedSourceMimeTypes` — непустой список разрешённых канонических MIME-типов; `quality` — 0–100 для кодеков с потерями, 0–9 для PNG; `avifSpeed` — null или 0–10 только для AVIF. Некорректные значения вызывают `InvalidArgumentException`.

**ImageProcessingLimits**

Аргументы конструктора: `maxInputBytes` (33 554 432), `maxPixels` (16 000 000), `maxWidth` (8192), `maxHeight` (8192), `maxOutputBytes` (67 108 864). Все значения положительные. Не являются гарантированным ограничением памяти и процессорного времени нативных кодеков.

**MimeTypeAliases::normalize(string $mimeType): string**

Нормализует известные псевдонимы MIME-типов изображений. Не является универсальным валидатором MIME-типа.

Классы пространства `Internal` не относятся к публичному API. Чтение файлов и потоков, прикладные настройки и преобразование исключений остаются у потребителя.

## Разработка

`composer check` — Pest и PHPStan; `composer bench` — PHPBench. CI рассчитан на PHP 8.4 и 8.5.

Лицензия MIT.
