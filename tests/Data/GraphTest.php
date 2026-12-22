<?php
namespace BlueFission\Tests\Data;

use BlueFission\Data\Graph\Graph;
use BlueFission\Data\Graph\Node;
use BlueFission\Behavioral\Behaviors\Event;

class GraphTest extends \PHPUnit\Framework\TestCase
{
    public function testAddNodeFiresItemAdded()
    {
        $graph = new Graph();
        $added = false;

        $graph->when(new Event(Event::ITEM_ADDED), function () use (&$added) {
            $added = true;
        });

        $graph->addNode(new Node('alpha'));

        $this->assertTrue($added);
        $this->assertInstanceOf(Node::class, $graph->node('alpha'));
    }

    public function testConnectAddsEdgesAndNeighbors()
    {
        $graph = new Graph();
        $graph->connect('a', 'b', ['weight' => 2]);

        $this->assertSame(['b'], $graph->neighbors('a'));
        $this->assertSame(['weight' => 2], $graph->edgeAttributes('a', 'b'));
    }

    public function testShortestPathUsesFitnessFunction()
    {
        $graph = new Graph();
        $graph->connect('a', 'b', ['weight' => 5]);
        $graph->connect('a', 'c', ['weight' => 1]);
        $graph->connect('c', 'b', ['weight' => 1]);

        $path = $graph->shortestPath('a', 'b', function (array $attributes): int {
            return (int)($attributes['weight'] ?? 0);
        });

        $this->assertSame(['a', 'c', 'b'], $path);
    }

    public function testNodeTraitsPreserveIdentityAndEdgeApi()
    {
        $node = new Node(' alpha ');
        $node->addEdge('beta', ['weight' => 3, 'label' => 'link']);

        $this->assertSame('alpha', $node->name());
        $this->assertSame('alpha', $node->getName());
        $this->assertTrue($node->hasEdge('beta'));
        $this->assertSame(['weight' => 3, 'label' => 'link'], $node->getEdgeAttributes('beta'));

        $node->removeEdge('beta');

        $this->assertFalse($node->hasEdge('beta'));
        $this->assertNull($node->getEdgeAttributes('beta'));
    }

    public function testUndirectedGraphCreatesReverseEdge()
    {
        $graph = new Graph([], false);
        $graph->connect('a', 'b', ['weight' => 2]);

        $this->assertSame(['b'], $graph->neighbors('a'));
        $this->assertSame(['a'], $graph->neighbors('b'));
        $this->assertSame(['weight' => 2], $graph->edgeAttributes('b', 'a'));
    }

    public function testConstructorLoadsAdjacencyMap()
    {
        $graph = new Graph([
            'a' => ['b' => ['weight' => 4]],
            'b' => [],
        ]);

        $this->assertSame(['b'], $graph->neighbors('a'));
        $this->assertSame(['weight' => 4], $graph->edgeAttributes('a', 'b'));
        $this->assertInstanceOf(Node::class, $graph->node('b'));
    }
}
