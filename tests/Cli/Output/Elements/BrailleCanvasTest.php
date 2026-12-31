<?php

namespace BlueFission\Tests\Cli\Output\Elements;

use BlueFission\Cli\Output\Elements\BrailleCanvas;
use PHPUnit\Framework\TestCase;

final class BrailleCanvasTest extends TestCase
{
    public function testPixelCoordinatesMapToUnicodeBrailleDots(): void
    {
        $canvas = new BrailleCanvas(2, 1, false);
        $canvas->setPixel(1, 1, 'white');
        $canvas->setPixel(4, 4, 'white');

        self::assertSame("⠁⢀", $canvas->render());
        self::assertSame(4, $canvas->pixelWidth());
        self::assertSame(4, $canvas->pixelHeight());
    }

    public function testIndependentLayersMergeDotColorsWithinOneCell(): void
    {
        $canvas = new BrailleCanvas(1, 1, true);
        $canvas->setPixel(1, 1, 'red', 1.0, 'red');
        $canvas->setPixel(2, 1, 'blue', 1.0, 'blue');

        $output = $canvas->render();

        self::assertStringContainsString('38;2;128;0;128m', $output);
        self::assertStringContainsString('⠉', $output);
    }

    public function testFadeAndTextOverlayAreSupported(): void
    {
        $canvas = new BrailleCanvas(2, 1, false);
        $canvas->setPixel(1, 1, 'green');
        self::assertSame('⠁⠀', $canvas->render());

        $canvas->fade(0.0);
        self::assertSame('⠀⠀', $canvas->render());

        $canvas->drawText(2, 1, 'A');
        self::assertSame('⠀A', $canvas->render());
    }

    public function testPixelSinkAcceptsDownstreamFrameData(): void
    {
        $canvas = new BrailleCanvas(1, 1, false);
        $sink = $canvas->pixelSink('video');
        $sink(1, 1, '#ffffff');
        self::assertSame('⠁', $canvas->render());
    }
}
