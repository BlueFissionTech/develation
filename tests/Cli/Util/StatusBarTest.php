<?php
namespace BlueFission\Tests;

use BlueFission\Cli\Util\StatusBar;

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
                'pipes' => ['color' => 'gray', 'styles' => ['dim']],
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
}
