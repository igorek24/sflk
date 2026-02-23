<?php

declare(strict_types=1);

namespace App\Factory;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeFactory
{
    public function createPng(
        string $url,
        int $size = 300,
        string $foreground = '#000000',
        string $background = '#ffffff',
    ): string {
        $fg = $this->hexToColor($foreground);
        $bg = $this->hexToColor($background);

        $builder = new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: $fg,
            backgroundColor: $bg,
        );

        return $builder->build()->getString();
    }

    public function createSvg(
        string $url,
        int $size = 300,
        string $foreground = '#000000',
        string $background = '#ffffff',
    ): string {
        $fg = $this->hexToColor($foreground);
        $bg = $this->hexToColor($background);

        $builder = new Builder(
            writer: new SvgWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: $fg,
            backgroundColor: $bg,
        );

        return $builder->build()->getString();
    }

    public function createDataUri(string $url, int $size = 300): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        return $builder->build()->getDataUri();
    }

    private function hexToColor(string $hex): Color
    {
        $hex = ltrim($hex, '#');

        return new Color(
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        );
    }
}
