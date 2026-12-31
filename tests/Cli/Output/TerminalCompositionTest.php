<?php

namespace BlueFission\Tests\Cli\Output;

use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\TerminalText;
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
}
