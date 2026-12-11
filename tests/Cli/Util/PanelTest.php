<?php

namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Util\Panel;
use BlueFission\Cli\Util\ProgressBar;
use BlueFission\Cli\Util\Support\TerminalText;
use PHPUnit\Framework\TestCase;

class PanelTest extends TestCase
{
    public function testRendersMultilineContentInsideBorder(): void
    {
        $panel = new Panel("First line\nSecond line");

        $output = $panel->render();
        $lines = explode(PHP_EOL, $output);

        $this->assertCount(4, $lines);
        $this->assertStringContainsString('First line', $output);
        $this->assertStringContainsString('Second line', $output);

        $widths = array_map(
            fn (string $line) => TerminalText::visibleWidth($line),
            $lines
        );

        $this->assertSame(1, count(array_unique($widths)));
    }

    public function testConfiguredWidthProducesConsistentOuterWidth(): void
    {
        $panel = new Panel('A longer line than the panel', [
            'width' => 18,
            'padding' => 1,
        ]);

        $lines = explode(PHP_EOL, $panel->render());

        foreach ($lines as $line) {
            $this->assertSame(18, TerminalText::visibleWidth($line));
        }
    }

    public function testConfiguredHeightPadsContentToRequestedHeight(): void
    {
        $panel = new Panel('Only line', ['height' => 3]);

        $this->assertCount(5, explode(PHP_EOL, $panel->render()));
    }

    public function testAcceptsRenderableContent(): void
    {
        $progress = new ProgressBar(10, 5);
        $progress->setCurrent(5);

        $panel = new Panel($progress);
        $this->assertStringContainsString('50%', $panel->render());
    }

    public function testAcceptsTraversableLineCollections(): void
    {
        $lines = (static function () {
            yield 'First';
            yield 'Second';
        })();

        $panel = new Panel($lines);

        $this->assertSame(['First', 'Second'], $panel->content());
    }

    public function testContentCanBeRetrievedAndReplaced(): void
    {
        $panel = new Panel('Original');
        $this->assertSame(['Original'], $panel->content());

        $panel->content(['Replacement', 'Second']);
        $this->assertSame(['Replacement', 'Second'], $panel->content());
    }

    public function testRejectsUnsupportedContentObjects(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Panel(new \stdClass());
    }
}
