<?php

declare(strict_types=1);

namespace Componenta\Image\Processing\Benchmarks;

use Componenta\Image\Processing\GdProcessor;
use Componenta\Image\Processing\ImageProcessingOptions;
use PhpBench\Attributes as Bench;

#[Bench\BeforeMethods('prepare')]
#[Bench\Revs(5)]
#[Bench\Iterations(3)]
final class GdProcessorBench
{
    private string $source;
    private ImageProcessingOptions $options;

    public function prepare(): void
    {
        $image = imagecreatetruecolor(512, 512);
        imagefilledrectangle($image, 0, 0, 511, 511, imagecolorallocate($image, 70, 120, 200));
        ob_start();
        try {
            imagepng($image);
            $this->source = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->options = new ImageProcessingOptions('image/jpeg', ['image/png'], 82);
    }

    public function benchPngToJpeg(): void
    {
        GdProcessor::process($this->source, $this->options);
    }
}
