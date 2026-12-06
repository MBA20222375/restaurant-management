<?php

namespace App\Services;

use App\Models\RestaurantTable;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function contentFor(RestaurantTable $table): string
    {
        $table->ensureQrToken();

        return $table->qrUrl();
    }

    /**
     * SVG markup for embedding in a page.
     */
    public function svg(RestaurantTable $table, int $size = 240): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd);
        $writer = new Writer($renderer);

        return $writer->writeString($this->contentFor($table));
    }

    /**
     * High resolution PNG binary, drawn with GD straight from the QR matrix.
     */
    public function png(RestaurantTable $table, int $size = 1000): string
    {
        $matrix = Encoder::encode($this->contentFor($table), ErrorCorrectionLevel::M())->getMatrix();

        $modules = $matrix->getWidth();
        $quietZone = 4;
        $totalModules = $modules + ($quietZone * 2);
        $scale = max(1, (int) floor($size / $totalModules));
        $pixels = $totalModules * $scale;

        $image = imagecreatetruecolor($pixels, $pixels);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $pixels, $pixels, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $left = ($x + $quietZone) * $scale;
                    $top = ($y + $quietZone) * $scale;
                    imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }
}
