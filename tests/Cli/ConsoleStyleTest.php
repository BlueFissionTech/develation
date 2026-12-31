<?php

namespace BlueFission\Tests\Cli;

use BlueFission\Cli\Console;
use PHPUnit\Framework\TestCase;

final class ConsoleStyleTest extends TestCase
{
    public function testConsoleExposesDefaultSemanticStyleRoles(): void
    {
        $console = new Console(['supportsColors' => false]);

        self::assertArrayHasKey('warning', $console->styles());
        self::assertSame(['color' => 'red', 'styles' => ['bold']], $console->style('alert'));
        self::assertSame('warning', $console->styled('warning', 'warning'));
    }

    public function testStyleDefinitionsCanBeOverriddenIndividuallyOrTogether(): void
    {
        $console = new Console(['supportsColors' => false]);
        $console->style('warning', ['color' => 'magenta']);
        $console->styles(['risk' => ['color' => 'red', 'styles' => ['bold']]]);

        self::assertSame(['color' => 'magenta'], $console->style('warning'));
        self::assertSame('risk', $console->styled('risk', 'risk'));
        self::assertSame('plain', $console->styled('plain', 'unknown'));
    }
}
