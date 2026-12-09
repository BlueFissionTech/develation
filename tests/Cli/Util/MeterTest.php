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

}
