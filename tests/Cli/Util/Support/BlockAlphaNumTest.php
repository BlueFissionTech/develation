<?php

namespace BlueFission\Tests\Cli\Util\Support;

use BlueFission\Cli\Output\Support\BlockAlphaNum;
use PHPUnit\Framework\TestCase;

class BlockAlphaNumTest extends TestCase
{
    public function testOnlyTheThreeRequestedFamiliesAreExposed(): void
    {
        $this->assertSame(['compact', 'heavy', 'wire'], array_keys(BlockAlphaNum::fonts()));
    }

    public function testCompactAlphanumericGlyphsAndExistingPunctuationAreAvailable(): void
    {
        foreach (str_split('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $character) {
            $this->assertNotNull(BlockAlphaNum::glyph($character, 'compact'), $character);
        }
        foreach (str_split(".,-:!?'\";+=/\()[]#@&%") as $character) {
            $this->assertNotNull(BlockAlphaNum::glyph($character, 'compact'), $character);
        }
    }

    public function testHeavyAndWireHaveTheirOwnCharacterCases(): void
    {
        foreach (str_split('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $character) {
            $this->assertNotNull(BlockAlphaNum::glyph($character, 'heavy'), $character);
        }
        foreach (str_split('0123456789abcdefghijklmnopqrstuvwxyz') as $character) {
            $this->assertNotNull(BlockAlphaNum::glyph($character, 'wire'), $character);
        }
    }

    public function testHeavySeparatesBlockForegroundFromItsBorderCharacterShadow(): void
    {
        $plain = BlockAlphaNum::glyph('A', 'heavy')['unicode'];
        $shadowed = BlockAlphaNum::glyph('A', 'heavy', ['shadow' => true])['unicode'];

        $this->assertSame(44, count(BlockAlphaNum::characters('heavy')));
        $this->assertSame(0, preg_match('/[\\x{2500}-\\x{257F}]/u', implode('', $plain)));
        $this->assertSame(1, preg_match('/[\\x{2500}-\\x{257F}]/u', implode('', $shadowed)));
        $this->assertGreaterThan(count($plain), count($shadowed));
    }

    public function testGlyphRowsAreProportionalOutsideCompact(): void
    {
        $compactA = BlockAlphaNum::glyph('A', 'compact')['ascii'];
        $compactI = BlockAlphaNum::glyph('I', 'compact')['ascii'];
        $heavyA = BlockAlphaNum::glyph('A', 'heavy')['ascii'];
        $heavyI = BlockAlphaNum::glyph('I', 'heavy')['ascii'];

        $this->assertSame(preg_match_all('/./us', $compactA[0]), preg_match_all('/./us', $compactI[0]));
        $this->assertNotSame(preg_match_all('/./us', $heavyA[0]), preg_match_all('/./us', $heavyI[0]));
    }

    public function testCompactAndHeavyShadowVariantsAreOptIn(): void
    {
        $compact = BlockAlphaNum::glyph('A', 'compact');
        $compactShadow = BlockAlphaNum::glyph('A', 'compact', ['shadow' => true]);
        $heavy = BlockAlphaNum::glyph('A', 'heavy');
        $heavyShadow = BlockAlphaNum::glyph('A', 'heavy', ['shadow' => true]);

        $this->assertNotSame($compact['unicode'], $compactShadow['unicode']);
        $this->assertNotSame($heavy['unicode'], $heavyShadow['unicode']);
        $this->assertSame(
            BlockAlphaNum::glyph('a', 'wire'),
            BlockAlphaNum::glyph('A', 'wire')
        );
        $this->assertSame(
            BlockAlphaNum::glyph('a', 'wire'),
            BlockAlphaNum::glyph('a', 'wire', ['shadow' => true])
        );
    }

    public function testEveryGlyphHasUnicodeAndAsciiRows(): void
    {
        foreach (array_keys(BlockAlphaNum::fonts()) as $font) {
            foreach (BlockAlphaNum::characters($font) as $character => $glyph) {
                $this->assertArrayHasKey('unicode', $glyph, "{$font}: {$character}");
                $this->assertArrayHasKey('ascii', $glyph, "{$font}: {$character}");
                $this->assertNotEmpty($glyph['unicode'], "{$font}: {$character}");
                $this->assertCount(count($glyph['unicode']), $glyph['ascii']);
            }
        }
    }

    public function testUnsupportedCharactersReturnNullAndUnknownFontsThrow(): void
    {
        $this->assertNull(BlockAlphaNum::glyph('~'));
        $this->assertNull(BlockAlphaNum::glyph('AB'));
        $this->expectException(\InvalidArgumentException::class);
        BlockAlphaNum::glyph('A', 'unknown');
    }

    public function testSupportsReflectsFontCoverage(): void
    {
        $this->assertTrue(BlockAlphaNum::supports('A', 'compact'));
        $this->assertTrue(BlockAlphaNum::supports('z', 'wire'));
        $this->assertFalse(BlockAlphaNum::supports('~', 'heavy'));
    }
}
