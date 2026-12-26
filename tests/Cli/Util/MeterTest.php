<?php
namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Output\Elements\Meter;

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

    public function testPartialColorOverridesInheritClassDefaults(): void
    {
        $meter = new class extends Meter {
            public function resolvedColors(): array
            {
                return $this->colorConfiguration();
            }
        };

        $meter->config(['colors' => ['filled' => 'green']]);
        $colors = $meter->resolvedColors();

        $this->assertSame('green', $colors['filled']);
        $this->assertSame('yellow', $colors['reserve']);
        $this->assertSame('red', $colors['boundary']);
        $this->assertSame('red', $colors['overflow']);
    }

}
