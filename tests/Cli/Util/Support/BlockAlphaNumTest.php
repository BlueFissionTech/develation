<?php

namespace BlueFission\Tests;

use BlueFission\Cli\Util\Support\BlockAlphaNum;

class BlockAlphaNumTest extends \PHPUnit\Framework\TestCase
{
    public function testAllFontMetadataIsAvailable(): void
    {
        $fonts = BlockAlphaNum::fonts();

        $this->assertSame(
            ['compact', 'solid', 'outline', 'shadow'],
            array_keys($fonts)
        );

        $this->assertSame([5, 7, 7, 8], array_column($fonts, 'height'));
        $this->assertSame([3, 5, 5, 6], array_column($fonts, 'cell_width'));
    }

    public function testEveryFontContainsAlphabetDigitsAndPunctuation(): void
    {
        foreach (array_keys(BlockAlphaNum::fonts()) as $font) {
            $characters = BlockAlphaNum::characters($font);

            foreach (str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789') as $character) {
                $this->assertArrayHasKey($character, $characters, "{$font}: {$character}");
            }

            foreach (str_split(' ., -:!?\'";+=/\\()[]#@&%') as $character) {
                $this->assertArrayHasKey($character, $characters, "{$font}: {$character}");
            }
        }
    }

    public function testEveryGlyphHasUnicodeAndAsciiRowsMatchingFontMetrics(): void
    {
        foreach (BlockAlphaNum::fonts() as $font => $metadata) {
            foreach (BlockAlphaNum::characters($font) as $character => $glyph) {
                $this->assertIsArray($glyph, "{$font}: missing glyph {$character}");

                foreach (['unicode', 'ascii'] as $charset) {
                    $this->assertCount(
                        $metadata['height'],
                        $glyph[$charset],
                        "{$font}: {$charset} height for {$character}"
                    );

                    foreach ($glyph[$charset] as $row) {
                        $width = $charset === 'unicode'
                            ? preg_match_all('/./u', $row)
                            : strlen($row);

                        $this->assertSame(
                            $metadata['cell_width'],
                            $width,
                            "{$font}: {$charset} width for {$character}"
                        );
                    }
                }
            }
        }
    }

    public function testUnicodeAndAsciiGlyphsUseTheirExpectedBlocks(): void
    {
        $glyph = BlockAlphaNum::glyph('A');

        $this->assertStringContainsString("\u{2588}", implode('', $glyph['unicode']));
        $this->assertStringContainsString('#', implode('', $glyph['ascii']));
        $this->assertNotSame($glyph['unicode'], $glyph['ascii']);
    }

    public function testFontStylesProduceDistinctGlyphs(): void
    {
        $compact = BlockAlphaNum::glyph('A', 'compact');
        $solid = BlockAlphaNum::glyph('A', 'solid');
        $outline = BlockAlphaNum::glyph('A', 'outline');
        $shadow = BlockAlphaNum::glyph('A', 'shadow');

        $this->assertNotSame($compact['ascii'], $solid['ascii']);
        $this->assertNotSame($solid['ascii'], $outline['ascii']);
        $this->assertNotSame($solid['ascii'], $shadow['ascii']);
        $this->assertStringContainsString('.', implode('', $shadow['ascii']));
    }

    public function testGlyphLookupIsCaseInsensitive(): void
    {
        $this->assertSame(BlockAlphaNum::glyph('A'), BlockAlphaNum::glyph('a'));
    }

    public function testUnsupportedCharactersReturnNull(): void
    {
        $this->assertNull(BlockAlphaNum::glyph('~'));
        $this->assertNull(BlockAlphaNum::glyph('AB'));
    }

    public function testSupportsReportsGlyphAvailability(): void
    {
        foreach (array_keys(BlockAlphaNum::fonts()) as $font) {
            $this->assertTrue(BlockAlphaNum::supports('A', $font));
            $this->assertTrue(BlockAlphaNum::supports(' ', $font));
            $this->assertFalse(BlockAlphaNum::supports('~', $font));
        }
    }

    public function testUnknownFontThrowsAnException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockAlphaNum::glyph('A', 'unknown');
    }
}
