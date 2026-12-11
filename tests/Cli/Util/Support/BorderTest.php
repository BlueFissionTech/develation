<?php

namespace BlueFission\Tests;

use BlueFission\Cli\Util\Support\Border;
use BlueFission\Cli\Util\Support\BorderChars;

class BorderTest extends \PHPUnit\Framework\TestCase
{
    public function testMixedDoubleExteriorAndLightInteriorTopJunction(): void
    {
        if (!BorderChars::supportsUnicode()) {
            $this->markTestSkipped('Unicode terminal support is unavailable.');
        }

        $output = (new Border())->horizontal(
            [4, 3],
            1,
            'top',
            'double',
            'light'
        );

        $this->assertStringStartsWith('╔', $output);
        $this->assertStringContainsString('╤', $output);
        $this->assertStringEndsWith('╗', $output);
    }

    public function testMixedDoubleExteriorAndLightInteriorSideJunctions(): void
    {
        if (!BorderChars::supportsUnicode()) {
            $this->markTestSkipped('Unicode terminal support is unavailable.');
        }

        $output = (new Border())->horizontal(
            [3, 3],
            1,
            'middle',
            'double',
            'light'
        );

        $this->assertStringStartsWith('╟', $output);
        $this->assertStringEndsWith('╢', $output);
    }

    public function testTitlePreservesEmbeddedAnsiFormatting(): void
    {
        $title = "\033[31mRed\033[0m";

        $output = (new Border())->horizontal(
            [12],
            1,
            'top',
            'light',
            'light',
            $title,
            'white'
        );

        $this->assertStringContainsString($title, $output);
    }

    public function testNoBorderStyleProducesNoBoundary(): void
    {
        $output = (new Border())->horizontal(
            [4, 3],
            1,
            'top',
            'none',
            'none'
        );

        $this->assertSame('', $output);
    }
}
