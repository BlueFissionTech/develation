<?php
namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Output\Elements\StatusBar;
use BlueFission\Cli\Output\Support\Ansi;

class StatusBarTest extends \PHPUnit\Framework\TestCase
{
    public function testRenderStatusBar()
    {
        $status = new StatusBar();
        $status->set('tick', '10');
        $status->set('mode', 'run');

        $this->assertSame('tick: 10 | mode: run', $status->render());
    }

    public function testRenderWithWidth()
    {
        $status = new StatusBar();
        $status->set('tick', '100');
        $status->set('mode', 'running');

        $output = $status->render(12);

        $this->assertSame(12, strlen($output));
    }
    public function testAcceptsGeneralAndPerItemColorConfiguration()
    {
        $status = new StatusBar([
            'colors' => [
                'text' => 'gray',
                'separator' => ['color' => 'gray', 'styles' => ['dim']],
                'items' => [
                    'tick' => ['label' => 'cyan', 'value' => 'green'],
                ],
            ],
        ]);

        $colors = $status->config('colors');
        $this->assertSame('gray', $colors['text']);
        $this->assertSame('cyan', $colors['items']['tick']['label']);
        $this->assertSame('green', $colors['items']['tick']['value']);
    }
    public function testPartialColorOverridesInheritNestedDefaults(): void
    {
        $status = new class extends StatusBar {
            public function resolvedColors(): array
            {
                return $this->colorConfiguration();
            }

            public function fit(string $line, int $width): string
            {
                return $this->fitWidth($line, $width);
            }
        };

        $status->config(['colors' => [
            'items' => ['tick' => ['label' => 'blue']],
        ]]);

        $colors = $status->resolvedColors();
        $this->assertSame('blue', $colors['items']['tick']['label']);
        $this->assertSame('green', $colors['items']['tick']['value']);
        $this->assertSame('magenta', $colors['items']['mode']);
        $this->assertSame(['color' => 'gray', 'styles' => ['dim']], $colors['separator']);

        $truncated = $status->fit("\033[31mabcdef\033[0m", 5);
        $this->assertSame('ab...', Ansi::strip($truncated));
        $this->assertStringContainsString(Ansi::RESET, $truncated);
        $this->assertStringEndsWith('...', $truncated);
        $this->assertSame('界...', $status->fit('界abcd', 5));

        $status->config(['colors' => ['separator' => ['styles' => []]]]);
        $this->assertSame([], $status->resolvedColors()['separator']['styles']);
    }

}
