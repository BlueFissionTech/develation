<?php

namespace BlueFission\Tests\Cli\Util\Support;

use BlueFission\Cli\Output\Support\Border;
use BlueFission\Cli\Output\Support\TerminalText;
use BlueFission\Cli\Output\Support\BorderChars;

class BorderTest extends \PHPUnit\Framework\TestCase
{
    public function testShadowGlyphsResolveToDoubleLineCharacters(): void
    {
        $this->assertSame(
            BorderChars::supportsUnicode() ? '╗' : '+',
            BorderChars::shadow('cap')
        );
        $this->assertSame(
            BorderChars::supportsUnicode() ? '║' : '|',
            BorderChars::shadow('vertical')
        );
        $this->assertSame(
            BorderChars::supportsUnicode() ? '═' : '-',
            BorderChars::shadow('horizontal')
        );
    }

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

    public function testTitleSuffixIsRightAlignedOnTopBorder(): void
    {
        $suffix = BorderChars::supportsUnicode() ? '[▲]' : '[^]';
        $horizontal = BorderChars::supportsUnicode() ? '─' : '-';
        $right = BorderChars::supportsUnicode() ? '┐' : '+';

        $output = (new Border())->horizontal(
            [64],
            0,
            'top',
            'light',
            'light',
            'Panel Name',
            null,
            0,
            $suffix
        );

        $this->assertStringContainsString('Panel Name', $output);
        $this->assertGreaterThan(
            strpos($output, 'Panel Name'),
            strpos($output, $suffix)
        );
        $this->assertStringEndsWith($suffix . $horizontal . $right, $output);
        $this->assertSame(66, TerminalText::visibleWidth($output));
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
