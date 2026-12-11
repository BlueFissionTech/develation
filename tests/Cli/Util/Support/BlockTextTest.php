<?php

namespace BlueFission\\Tests\\Cli\\Util\\Support;

use BlueFission\\Cli\\Util\\Support\\BlockAlphaNum;
use BlueFission\\Cli\\Util\\Support\\BlockText;
use PHPUnit\\Framework\\TestCase;

class BlockTextTest extends TestCase
{
    public function testItComposesCompactGlyphsIntoRows(): void
    {
        $rows = BlockText::compose('A', 'compact', ['charset' => 'ascii']);
        $this->assertCount(5, $rows);
        $this->assertSame('###', $rows[0]);
        $this->assertSame('###', $rows[2]);
    }

    public function testItComposesEachFamilyUsingItsOwnGlyphMetrics(): void
    {
        foreach (['compact', 'heavy', 'wire'] as $font) {
            $rows = BlockText::compose('Az 09', $font, ['charset' => 'ascii']);
            $this->assertNotEmpty($rows, $font);
            $this->assertGreaterThan(0, max(array_map('strlen', $rows)), $font);
        }
    }

    public function testItRendersRowsAsANewlineDelimitedString(): void
    {
        $this->assertSame(
            implode("\\n", BlockText::compose('A', 'compact', ['charset' => 'ascii'])),
            BlockText::render('A', 'compact', ['charset' => 'ascii'])
        );
    }

    public function testItUsesTheRequestedCharset(): void
    {
        $unicode = BlockText::compose('A', 'compact', ['charset' => 'unicode']);
        $ascii = BlockText::compose('A', 'compact', ['charset' => 'ascii']);
        $this->assertStringContainsString('█', implode('', $unicode));
        $this->assertStringContainsString('#', implode('', $ascii));
    }

    public function testItComposesProportionalGlyphsWithoutFixedWidthPadding(): void
    {
        $a = BlockText::compose('A', 'heavy', ['charset' => 'ascii']);
        $i = BlockText::compose('I', 'heavy', ['charset' => 'ascii']);
        $this->assertNotSame(strlen($a[0]), strlen($i[0]));
    }

    public function testItSupportsOptionalFamilySpecificShadows(): void
    {
        $plainCompact = BlockText::compose('A', 'compact', ['charset' => 'unicode']);
        $shadowCompact = BlockText::compose('A', 'compact', ['charset' => 'unicode', 'shadow' => true]);
        $plainHeavy = BlockText::compose('A', 'heavy', ['charset' => 'unicode']);
        $shadowHeavy = BlockText::compose('A', 'heavy', ['charset' => 'unicode', 'shadow' => true]);

        $this->assertNotSame($plainCompact, $shadowCompact);
        $this->assertNotSame($plainHeavy, $shadowHeavy);
    }

    public function testWireRetainsLowercaseAndAcceptsUppercaseInput(): void
    {
        $this->assertSame(
            BlockText::compose('abc', 'wire', ['charset' => 'ascii']),
            BlockText::compose('ABC', 'wire', ['charset' => 'ascii'])
        );
    }

    public function testItPreservesSourceLineBreaksAndLineSpacing(): void
    {
        $rows = BlockText::compose("A\\nA", 'compact', ['charset' => 'ascii', 'line_spacing' => 2]);
        $this->assertCount(12, $rows);
        $this->assertSame('', $rows[5]);
        $this->assertSame('', $rows[6]);
    }

    public function testItUsesFallbackForUnsupportedCharacters(): void
    {
        $this->assertSame(
            BlockText::compose('A?A', 'compact', ['charset' => 'ascii']),
            BlockText::compose('A~A', 'compact', ['charset' => 'ascii'])
        );
    }

    public function testEmptyFallbackLeavesAnEmptyGlyphArea(): void
    {
        $rows = BlockText::compose('A~A', 'compact', ['charset' => 'ascii', 'fallback' => '']);
        $this->assertNotEmpty($rows);
    }

    public function testEmptyInputReturnsNoRows(): void
    {
        $this->assertSame([], BlockText::compose(''));
        $this->assertSame('', BlockText::render(''));
    }

    public function testItRejectsUnknownOptionsAndInvalidSpacing(): void
    {
        try {
            BlockText::compose('A', 'compact', ['charcter_spacing' => 2]);
            $this->fail('Expected unknown option to be rejected.');
        } catch (\\InvalidArgumentException $exception) {
            $this->assertStringContainsString('Unknown BlockText option', $exception->getMessage());
        }

        $this->expectException(\\InvalidArgumentException::class);
        BlockText::compose('A', 'compact', ['character_spacing' => -1]);
    }

    public function testItRejectsInvalidCharsetAndUnknownFont(): void
    {
        try {
            BlockText::compose('A', 'compact', ['charset' => 'utf8']);
            $this->fail('Expected invalid charset to be rejected.');
        } catch (\\InvalidArgumentException $exception) {
            $this->assertStringContainsString('charset', $exception->getMessage());
        }

        $this->expectException(\\InvalidArgumentException::class);
        BlockText::compose('A', 'missing');
    }

    public function testFallbackValidationUsesTheSelectedFamily(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        BlockText::compose('A', 'compact', ['fallback' => '~']);
    }
}
