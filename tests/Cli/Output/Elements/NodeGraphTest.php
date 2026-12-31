<?php

namespace BlueFission\Tests\Cli\Output\Elements;

use BlueFission\Cli\Output\Elements\NodeGraph;
use BlueFission\Cli\Output\Elements\Panel;
use PHPUnit\Framework\TestCase;

final class NodeGraphTest extends TestCase
{
    public function testNodesAndSingleConnectionsRenderAsAnOrthogonalGraph(): void
    {
        $graph = new NodeGraph();
        $graph->addNode('system', 'SYSTEM', 2, 2, ['width' => 10, 'height' => 3]);
        $graph->addNode('process', 'PROCESS', 24, 2, ['width' => 10, 'height' => 3]);
        $graph->connect('system', 'process', 'single', ['label' => 'spawns']);

        $output = $graph->render();

        self::assertStringContainsString('SYSTEM', $output);
        self::assertStringContainsString('PROCESS', $output);
        self::assertStringContainsString('spawns', $output);
        self::assertMatchesRegularExpression('/[─-]/u', $output);
    }

    public function testDoubleDashedAndIconConnectionsAreAccepted(): void
    {
        $graph = new NodeGraph();
        $graph->addNode('a', 'A', 1, 1, ['width' => 6]);
        $graph->addNode('b', 'B', 20, 1, ['width' => 6]);
        $graph->addNode('c', 'C', 1, 10, ['width' => 6]);
        $graph->addNode('d', 'D', 20, 10, ['width' => 6]);
        $graph->connect('a', 'b', 'double');
        $graph->connect('c', 'd', 'dashed');
        $graph->connect('a', 'c', 'icon', ['icon' => '◆']);

        $output = $graph->render();

        self::assertMatchesRegularExpression('/[═-]/u', $output);
        self::assertMatchesRegularExpression('/[┄.]/u', $output);
        self::assertStringContainsString('◆', $output);
    }

    public function testGraphCanBeEmbeddedInPanel(): void
    {
        $graph = new NodeGraph();
        $graph->addNode('runtime', 'RUNTIME', 1, 1, ['width' => 12]);
        $panel = new Panel($graph, ['title' => 'SYSTEM MAP']);

        self::assertStringContainsString('SYSTEM MAP', $panel->render());
        self::assertStringContainsString('RUNTIME', $panel->render());
    }
}
