<?php

namespace BlueFission\Tests;

use BlueFission\Cli\Util\Support\BlockAlphaNum;

class BlockAlphaNumTest extends \PHPUnit\Framework\TestCase
{
    public function testCompactFontMetadataIsAvailable(): void
    {
        $this->assertSame([
            'height' => 5,
            'cell_width' => 3,
            'spacing' => 1,
            'description' => 'Compact geometric block lettering.',
        ], BlockAlphaNum::fonts()['compact']);
    }

    public function testCompactFontContainsAlphabetDigitsAndPunctuation(): void
    {
        $characters = BlockAlphaNum::characters();

        foreach (str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789') as $character) {
            $this->assertArrayHasKey($character, $characters);
        }

        foreach (str_split(' ., -:!?\'";+=/\()[]#@&%') as $character) {
            $this->assertArrayHasKey($character, $characters);
        }
    }

    public function testEveryGlyphHasUnicodeAndAsciiRowsOfConsistentHeight(): void
    {
        foreach (BlockAlphaNum::characters() as $character => $glyph) {
            $this->assertIsArray($glyph, "Missing glyph for {$character}");
            $this->assertCount(5, $glyph['unicode'], "Unicode height for {$character}");
            $this->assertCount(5, $glyph['ascii'], "ASCII height for {$character}");

            foreach (['unicode', 'ascii'] as $charset) {
                foreach ($glyph[$charset] as $row) {
                    $width = $charset === 'unicode'
                        ? preg_match_all('/./u', $row)
                        : strlen($row);

                    $this->assertSame(
                        3,
                        $width,
                        "{$charset} row width for {$character}"
                    );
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
        $this->assertContains('#', $glyph['ascii']);
        $this->assertNotSame($glyph['unicode'], $glyph['ascii']);
    }

    public function testGlyphLookupIsCaseInsensitive(): void
    {
        $this->assertSame(
            BlockAlphaNum::glyph('A'),
            BlockAlphaNum::glyph('a')
        );
    }

    public function testUnsupportedCharactersReturnNull(): void
    {
        $this->assertNull(BlockAlphaNum::glyph('~'));
        $this->assertNull(BlockAlphaNum::glyph('AB'));
    }

    public function testSupportsReportsGlyphAvailability(): void
    {
        $this->assertTrue(BlockAlphaNum::supports('A'));
        $this->assertTrue(BlockAlphaNum::supports(' '));
        $this->assertFalse(BlockAlphaNum::supports('~'));
    }

    public function testUnknownFontThrowsAnException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BlockAlphaNum::glyph('A', 'unknown');
    }
}
