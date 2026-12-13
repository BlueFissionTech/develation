<?php
namespace BlueFission\Tests;

use BlueFission\Cli\Util\Support\BlockChars;

class BlockCharsTest extends \PHPUnit\Framework\TestCase
{
    public function testQuadrantSpinnerRotatesClockwiseWhenUnicodeIsSupported(): void
    {
        if (!BlockChars::supportsUnicode()) {
            $this->markTestSkipped('Unicode terminal support is unavailable.');
        }

        $this->assertSame([
            "\u{2598}",
            "\u{259D}",
            "\u{2597}",
            "\u{2596}",
        ], BlockChars::frames());
    }

    public function testSelectionGlyphsSupportAsciiAndUnicode(): void
    {
        $this->assertSame('[x]', BlockChars::selection('checkbox', true, false));
        $this->assertSame('[ ]', BlockChars::selection('checkbox', false, false));
        $this->assertSame('(x)', BlockChars::selection('radio', true, false));
        $this->assertSame('( )', BlockChars::selection('radio', false, false));

        $this->assertSame('☑', BlockChars::selection('checkbox', true, true));
        $this->assertSame('☐', BlockChars::selection('checkbox', false, true));
        $this->assertSame('◉', BlockChars::selection('radio', true, true));
        $this->assertSame('◯', BlockChars::selection('radio', false, true));
    }

    public function testMenuNumberGlyphsSupportAsciiAndUnicode(): void
    {
        $this->assertSame('①', BlockChars::menuNumber(1, false, true));
        $this->assertSame('❶', BlockChars::menuNumber(1, true, true));
        $this->assertSame('1.', BlockChars::menuNumber(1, false, false));
        $this->assertSame('> 1.', BlockChars::menuNumber(1, true, false));
        $this->assertSame('⓿', BlockChars::menuNumber(0, true, true));
        $this->assertSame('⓴', BlockChars::menuNumber(20, true, true));
    }

    public function testMenuNumberRejectsUnsupportedValues(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        BlockChars::menuNumber(21, false, true);
    }

    public function testSelectionRejectsUnsupportedTypes(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        BlockChars::selection('toggle', true, true);
    }
}
