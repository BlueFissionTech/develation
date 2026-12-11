<?php

namespace BlueFission\Tests\Cli\Util\Support;

use BlueFission\Cli\Util\Support\BlockAlphaNum;
use BlueFission\Cli\Util\Support\BlockText;
use PHPUnit\Framework\TestCase;

class BlockTextTest extends TestCase
{
    public function testItComposesAStringIntoRows(): void
    {
        $rows = BlockText::compose('A', 'compact', ['charset' => 'ascii']);

        $this->assertCount(5, $rows);
        $this->assertSame(' # ', $rows[0]);
        $this->assertSame('###', $rows[2]);
    }

    public function testItComposesEverySupportedFontUsingItsOwnMetrics(): void
    {
        foreach (BlockAlphaNum::fonts() as $font => $metadata) {
            $rows = BlockText::compose('A', $font, ['charset' => 'ascii']);

            $this->assertCount($metadata['height'], $rows, $font);
            $this->assertSame($metadata['cell_width'], strlen($rows[0]), $font);
        }
    }

    public function testItRendersRowsAsANewlineDelimitedString(): void
    {
        $this->assertSame(
            implode("\n", BlockText::compose('A', 'compact', ['charset' => 'ascii'])),
            BlockText::render('A', 'compact', ['charset' => 'ascii'])
        );
    }

    public function testItUsesTheRequestedCharset(): void
    {
        $unicode = BlockText::compose('A', 'compact', ['charset' => 'unicode']);
        $ascii = BlockText::compose('A', 'compact', ['charset' => 'ascii']);

        $this->assertStringContainsString("\u{2588}", implode('', $unicode));
        $this->assertStringContainsString('#', implode('', $ascii));
    }

    public function testItComposesMultipleCharactersWithFontSpacing(): void
    {
        $rows = BlockText::compose('AA', 'compact', [
            'charset' => 'ascii',
            'character_spacing' => 2,
        ]);

        $this->assertSame(' #    # ', $rows[0]);
    }

    public function testItUsesWordSpacingForSpaceGlyphs(): void
    {
        $rows = BlockText::compose('A A', 'compact', [
            'charset' => 'ascii',
            'word_spacing' => 5,
        ]);

        $this->assertSame(' #       # ', $rows[0]);
    }

    public function testItPreservesSourceLineBreaksAndLineSpacing(): void
    {
        $rows = BlockText::compose("A\nA", 'compact', [
            'charset' => 'ascii',
            'line_spacing' => 2,
        ]);

        $this->assertCount(12, $rows);
        $this->assertSame(' # ', $rows[0]);
        $this->assertSame('', $rows[5]);
        $this->assertSame('', $rows[6]);
        $this->assertSame(' # ', $rows[7]);
    }

    public function testItPreservesBlankLines(): void
    {
        $rows = BlockText::compose("A\n\nA", 'compact', ['charset' => 'ascii']);

        $this->assertCount(15, $rows);
        $this->assertSame('', $rows[5]);
        $this->assertSame('', $rows[6]);
        $this->assertSame('', $rows[7]);
        $this->assertSame('', $rows[8]);
        $this->assertSame('', $rows[9]);
    }

    public function testItUsesFallbackForUnsupportedCharacters(): void
    {
        $fallback = BlockText::compose('A~A', 'compact', ['charset' => 'ascii']);
        $explicit = BlockText::compose('A?A', 'compact', ['charset' => 'ascii']);

        $this->assertSame($explicit, $fallback);
    }

    public function testEmptyFallbackUsesAnEmptyGlyphArea(): void
    {
        $rows = BlockText::compose('A~A', 'compact', [
            'charset' => 'ascii',
            'fallback' => '',
        ]);

        $this->assertSame(' #     # ', $rows[0]);
    }

    public function testEmptyInputReturnsNoRows(): void
    {
        $this->assertSame([], BlockText::compose(''));
        $this->assertSame('', BlockText::render(''));
    }

    public function testItRejectsUnknownOptions(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'compact', ['charcter_spacing' => 2]);
    }

    public function testItRejectsInvalidSpacing(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'compact', ['character_spacing' => -1]);
    }

    public function testItRejectsInvalidCharset(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'compact', ['charset' => 'utf8']);
    }

    public function testItRejectsUnknownFonts(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'missing');
    }

    public function testItRejectsMultiCharacterFallback(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'compact', ['fallback' => '??']);
    }

    public function testItRejectsUnsupportedFallbackCharacters(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockText::compose('A', 'compact', ['fallback' => '~']);
    }

    public function testFallbackUsesTheFontGlyphWhenAvailable(): void
    {
        $glyph = BlockAlphaNum::glyph('?');

        $rows = BlockText::compose('~', 'compact', ['charset' => 'ascii']);

        $this->assertSame($glyph['ascii'], $rows);
    }
}
