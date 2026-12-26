<?php

namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Output\Elements\Table;
use BlueFission\Cli\Output\Support\Border;
use BlueFission\Cli\Output\Support\BorderChars;

class TableTest extends \PHPUnit\Framework\TestCase
{
    public function testRenderTable(): void
    {
        $headers = ['Name', 'Age'];
        $rows = [
            ['Ada', 39],
            ['Bob', 7],
        ];

        $expected = implode(PHP_EOL, [
            '+------+-----+',
            '| Name | Age |',
            '+------+-----+',
            '| Ada  | 39  |',
            '| Bob  | 7   |',
            '+------+-----+',
        ]);

        $this->assertSame($expected, Table::render($headers, $rows));
    }

    public function testRenderTableWithTitle(): void
    {
        $output = (new Table())->renderTable(
            ['Name'],
            [['Ada']],
            ['title' => '1. Table Name', 'showTitle' => true]
        );

        $this->assertStringContainsString('[ 1. Table Name ]', $output);
        $lines = explode(PHP_EOL, $output);

        $this->assertSame(1, count(array_filter(
            $lines,
            fn ($line) => str_contains($line, '[ 1. Table Name ]')
        )));
        $this->assertSame(
            Table::visibleWidth($lines[0]),
            Table::visibleWidth($lines[1])
        );
        $this->assertSame(
            Table::visibleWidth($lines[1]),
            Table::visibleWidth($lines[count($lines) - 1])
        );
    }

    public function testBorderStyleCanSuppressBorderCharacters(): void
    {
        $this->assertSame('', BorderChars::styled('horizontal', 'none'));
    }

    public function testBorderRendersDoubleExteriorAndLightInteriorJunctions(): void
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

        $this->assertStringContainsString('╤', $output);
        $this->assertStringStartsWith('╔', $output);
        $this->assertStringEndsWith('╗', $output);
    }

    public function testVisibleWidthIgnoresAnsiSequences(): void
    {
        $this->assertSame(5, Table::visibleWidth("\033[31mHello\033[0m"));
    }

    public function testVisibleWidthHandlesWideCharacters(): void
    {
        if (!function_exists('mb_strwidth')) {
            $this->markTestSkipped('mbstring is unavailable.');
        }

        $this->assertSame(2, Table::visibleWidth('界'));
    }

    public function testVisibleWidthHandlesCombiningCharacters(): void
    {
        if (!function_exists('mb_strwidth')) {
            $this->markTestSkipped('mbstring is unavailable.');
        }

        $this->assertSame(1, Table::visibleWidth("e\u{0301}"));
    }

    public function testBorderCharacterSetCanFallBackToAscii(): void
    {
        $this->assertSame('+', BorderChars::char('top_left'));
    }
}
