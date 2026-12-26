<?php
namespace BlueFission\Tests\Cli\Util\Support;

use BlueFission\Cli\Output\Support\BlockChars;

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

        $this->assertSame('◼', BlockChars::selection('checkbox', true, true));
        $this->assertSame('◻', BlockChars::selection('checkbox', false, true));
        $this->assertSame('◉', BlockChars::selection('radio', true, true));
        $this->assertSame('◯', BlockChars::selection('radio', false, true));
    }

    public function testMenuIndicatorSupportsAsciiAndUnicode(): void
    {
        $this->assertSame('', BlockChars::menuIndicator(false, true));
        $this->assertSame('', BlockChars::menuIndicator(false, false));
        $this->assertSame("▸ ", BlockChars::menuIndicator(true, true));
        $this->assertSame("> ", BlockChars::menuIndicator(true, false));
    }

    public function testShadowGlyphsPreserveCustomCharactersAndMapKnownBlocks(): void
    {
        $this->assertSame('#', BlockChars::shadowGlyph('#', true));
        $this->assertSame('.', BlockChars::shadowGlyph('.', false));
        $this->assertSame('#', BlockChars::shadowGlyph(BlockChars::FULL, false));
        $this->assertSame('>', BlockChars::shadowGlyph(BlockChars::DARK_SHADE, false));
        $this->assertSame(BlockChars::FULL, BlockChars::shadowGlyph(BlockChars::FULL, true));
    }

    public function testSelectionRejectsUnsupportedTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BlockChars::selection('toggle', true, true);
    }
}
