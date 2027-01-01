<?php

namespace BlueFission\Tests\Cli\Output;

use BlueFission\Cli\Output\Components\Viewer;
use PHPUnit\Framework\TestCase;

final class ViewerPanelConfigTest extends TestCase
{
    public function testViewerAcceptsPanelPresentationOverrides(): void
    {
        $viewer = new Viewer(
            0,
            0,
            52,
            10,
            'SYSTEM TELEMETRY',
            0,
            false,
            false,
            ['title' => 'SYSTEM DISPLAY']
        );

        $output = implode(PHP_EOL, $viewer->draw());

        self::assertStringContainsString('SYSTEM DISPLAY', $output);
        self::assertStringContainsString('SYSTEM TELEMETRY', $output);
    }
}
