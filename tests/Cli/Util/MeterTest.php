<?php
namespace BlueFission\Tests;

use BlueFission\Cli\Util\Meter;

class MeterTest extends \PHPUnit\Framework\TestCase
{
    public function testAcceptsBatteryColorConfiguration()
    {
        $meter = new Meter(config: [
            'colors' => [
                'filled' => 'yellow',
                'reserve' => 'yellow',
                'overflow' => 'red',
            ],
        ]);

        $colors = $meter->config('colors');
        $this->assertSame('yellow', $colors['filled']);
        $this->assertSame('yellow', $colors['reserve']);
        $this->assertSame('red', $colors['overflow']);
    }

    public function testRenderPreservesPlainTextOutputWithoutAnsiSupport()
    {
        $meter = new Meter(total: 10, width: 4, overflowWidth: 2);
        $meter->setCurrent(5);

        $this->assertSame('▰▰▱▱ 50%', $meter->render());
    }
}
