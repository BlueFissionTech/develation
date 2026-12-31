<?php

namespace BlueFission\Tests\Cli\Output;

use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\TerminalText;
use BlueFission\Cli\Output\Components\Container;
use BlueFission\Cli\Output\Components\Text;
use PHPUnit\Framework\TestCase;

final class TerminalCompositionTest extends TestCase
{
    public function testOverlayPreservesAndReestablishesAnsiStylesByVisibleColumn(): void
    {
        $base = Ansi::colorize('ABCDE', 'red', [], true);
        $overlay = Ansi::colorize('XY', 'blue', [], true);

        $result = TerminalText::overlay($base, $overlay, 1, 5);

        self::assertSame('AXYDE', Ansi::strip($result));
        self::assertStringContainsString("\033[31m", $result);
        self::assertStringContainsString("\033[34m", $result);
    }

    public function testDrawableChildCompositionRetainsVisibleContentAndStyles(): void
    {
        $container = new Container(0, 0, 5, 1, 'ABCDE');
        $child = new Text(1, 0, 2, 1, Ansi::colorize('XY', 'blue', [], true));
        $container->addChild($child);

        $line = $container->draw()[0];

        self::assertSame('AXYDE', Ansi::strip($line));
        self::assertStringContainsString("\033[34m", $line);
    }

}
