<?php
namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Output\Elements\Canvas;
use BlueFission\Cli\Output\Support\Display;

class CanvasTest extends \PHPUnit\Framework\TestCase
{
    public function testRender()
    {
        $canvas = new Canvas(3, 2, '.');
        $canvas->set(2, 1, 'X');

        $expected = implode(PHP_EOL, [
            '.X.',
            '...',
        ]);

        $this->assertSame($expected, $canvas->render());
    }

    public function testRenderDiff()
    {
        $previous = new Canvas(3, 2, '.');
        $canvas = new Canvas(3, 2, '.');
        $canvas->set(2, 1, 'X');

        $output = $canvas->renderDiff($previous);

        $this->assertStringContainsString(Display::moveCursor(1, 1), $output);
        $this->assertStringContainsString('.X.', $output);
    }
}
