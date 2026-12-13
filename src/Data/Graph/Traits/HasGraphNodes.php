<?php

namespace BlueFission\Data\Graph\Traits;

use BlueFission\Arr;
use BlueFission\DevElation as Dev;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Data\Graph\Node;

/**
 * HasGraphNodes
 *
 * Provides node registration and lookup for graph-like Obj carriers.
 */
trait HasGraphNodes
{
    public function addNode(Node $node): void
    {
        $node = Dev::apply('_node', $node);
        if (!$node instanceof Node) {
            return;
        }

        $this->nodeMap()->set($node->getName(), $node);
        $this->edgeMap()->set($node->getName(), $node->edges());

        $node->when(Event::CHANGE, function () use ($node): void {
            $this->syncNode($node);
        });

        $this->dispatch(Event::ITEM_ADDED, ['node' => $node]);
        $this->dispatch(Event::CHANGE, ['node' => $node]);
        Dev::do('_node_added', [$node, $this]);
    }

    public function node(string $id): ?Node
    {
        $node = $this->nodeMap()->get($id);
        return $node instanceof Node ? $node : null;
    }

    public function nodes(): array
    {
        return $this->nodeMap()->val();
    }

    protected function ensureNode(string $id): Node
    {
        $node = $this->node($id);
        if ($node instanceof Node) {
            return $node;
        }

        $node = new Node($id);
        $this->addNode($node);

        return $node;
    }

    protected function syncNode(Node $node): void
    {
        $this->nodeMap()->set($node->getName(), $node);
        $this->edgeMap()->set($node->getName(), $node->edges());
    }

    protected function nodeMap(): Arr
    {
        $nodes = $this->_data['nodes'] ?? null;
        if (!$nodes instanceof Arr) {
            $nodes = new Arr([]);
            $this->_data['nodes'] = $nodes;
        }

        return $nodes;
    }
}
