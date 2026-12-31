<?php

namespace BlueFission\Tests\Cli\Output;

use BlueFission\Cli\Output\Components\Screen;
use PHPUnit\Framework\TestCase;

final class ScreenDispatcherTest extends TestCase
{
    public function testScreenImplementsItsDeclaredDispatcherContract(): void
    {
        $screen = new Screen();
        $screen->behavior('ready');
        $screen->dispatch('ready');

        self::assertTrue(method_exists($screen, 'when'));
        self::assertTrue(method_exists($screen, 'dispatch'));
        self::assertTrue(method_exists($screen, 'behavior'));
    }
}
