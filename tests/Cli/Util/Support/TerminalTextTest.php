<?php

namespace BlueFission\Tests\Cli\Util\Support;

use PHPUnit\Framework\TestCase;
use BlueFission\Cli\Output\Support\TerminalText;

class TerminalTextTest extends TestCase
{
    public function testItStripsAnsiSequences(): void
    {
        $text = "\033[31mHello\033[0m";

        $this->assertSame(
            'Hello',
            TerminalText::stripAnsi($text)
        );
    }

    public function testItMeasuresVisibleWidthWithoutAnsi(): void
    {
        $text = "\033[31mHello\033[0m";

        $this->assertSame(
            5,
            TerminalText::visibleWidth($text)
        );
    }

    public function testItMeasuresWideUnicodeCharacters(): void
    {
        if (!function_exists('mb_strwidth')) {
            $this->markTestSkipped('mbstring is unavailable.');
        }

        $this->assertSame(
            2,
            TerminalText::visibleWidth('界')
        );
    }

    public function testItMeasuresCombiningCharacters(): void
    {
        if (!function_exists('mb_strwidth')) {
            $this->markTestSkipped('mbstring is unavailable.');
        }

        $this->assertSame(
            1,
            TerminalText::visibleWidth("e\u{0301}")
        );
    }

    public function testItTruncatesTextToVisibleWidth(): void
    {
        $this->assertSame(
            'Hello...',
            TerminalText::truncate('Hello World', 8)
        );
    }

    public function testItPreservesAndResetsAnsiFormattingWhenTruncated(): void
    {
        $text = "\033[31mHello World\033[0m";

        $result = TerminalText::truncate($text, 8);

        $this->assertSame(
            "\033[31mHello\033[0m...",
            $result
        );

        $this->assertSame(
            8,
            TerminalText::visibleWidth($result)
        );
    }

    public function testItPadsLeftAlignedText(): void
    {
        $this->assertSame(
            'Name    ',
            TerminalText::pad('Name', 8)
        );
    }

    public function testItPadsRightAlignedText(): void
    {
        $this->assertSame(
            '    Name',
            TerminalText::pad('Name', 8, 'right')
        );
    }

    public function testItPadsCenteredText(): void
    {
        $this->assertSame(
            '  Name  ',
            TerminalText::pad('Name', 8, 'center')
        );
    }

    public function testItFitsTextToExactWidth(): void
    {
        $this->assertSame(
            'Hello...',
            TerminalText::fit('Hello World', 8)
        );

        $this->assertSame(
            'Name    ',
            TerminalText::fit('Name', 8)
        );
    }
}
