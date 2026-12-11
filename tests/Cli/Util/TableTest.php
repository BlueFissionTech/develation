<?php
namespace BlueFission\Tests;

use BlueFission\Cli\Util\Table;
use BlueFission\Cli\Util\Support\BorderChars;

class TableTest extends \PHPUnit\Framework\TestCase
{
    public function testRenderTable()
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
        $table = new Table();

        $output = $table->renderTable(
            ['Name'],
            [['Ada']],
            ['title' => '1. Table Name', 'showTitle' => true]
        );

        $this->assertStringContainsString('[ 1. Table Name ]', $output);
        $this->assertSame(
            1,
            count(array_filter(explode(PHP_EOL, $output), fn ($line) =>
                str_contains($line, '[ 1. Table Name ]')
            ))
        );
    }

    public function testBorderStyleCanSuppressBorderCharacters(): void
    {
        $this->assertSame('', BorderChars::styled('horizontal', 'none'));
    }

    public function testVisibleWidthIgnoresAnsiSequences(): void
    {
        $text = "\033[31mHello\033[0m";

        $this->assertSame(5, Table::visibleWidth($text));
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
