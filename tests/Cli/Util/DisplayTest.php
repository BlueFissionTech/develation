<?php
namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Output\Support\Display;

class DisplayTest extends \PHPUnit\Framework\TestCase
{
    public function testRewriteLine()
    {
        $this->assertSame("\r\033[2KHello", Display::rewriteLine('Hello'));
    }

    public function testMoveCursor()
    {
        $this->assertSame("\033[3;5H", Display::moveCursor(5, 3));
    }
}
