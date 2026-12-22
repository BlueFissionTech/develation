<?php

namespace BlueFission\Data\Graph\Traits;

use BlueFission\Arr;
use BlueFission\DevElation as Dev;
use BlueFission\Behavioral\Behaviors\Event;

/**
 * HasNodeEdges
 *
 * Provides an adjacency map and edge mutation API for node-like Obj carriers.
 * The consuming class supplies the underlying _data storage and event system.
 */
trait HasNodeEdges
{
    public function edges(): array
    {
        return Arr::toArray($this->edges);
    }

    public function getEdges(): array
    {
        return $this->edges();
    }

    public function hasEdge(string $nodeName): bool
    {
        return $this->edgeMap()->hasKey($nodeName);
    }

    public function addEdge(string $nodeName, array $attributes = []): self
    {
        $attributes = Arr::toArray($attributes);
        $attributes = Dev::apply('_edge', $attributes);
        $this->edgeMap()->set($nodeName, $attributes);
        $this->dispatch(Event::ITEM_ADDED, [
            'node' => $this->name(),
            'edge' => $nodeName,
            'attributes' => $attributes,
        ]);
        $this->dispatch(Event::CHANGE, ['node' => $this->name(), 'edge' => $nodeName]);
        Dev::do('_edge_added', [$this, $nodeName, $attributes]);

        return $this;
    }

    public function removeEdge(string $nodeName): self
    {
        $this->edgeMap()->delete($nodeName);

        $this->dispatch(Event::DELETED, ['node' => $this->name(), 'edge' => $nodeName]);
        $this->dispatch(Event::CHANGE, ['node' => $this->name(), 'edge' => $nodeName]);
        Dev::do('_edge_removed', [$this, $nodeName]);

        return $this;
    }

    public function getEdgeAttributes(string $nodeName): ?array
    {
        $edges = $this->edgeMap()->val();
        if (!Arr::hasKey($edges, $nodeName)) {
            return null;
        }

        $attributes = $edges[$nodeName];
        if (!Arr::is($attributes)) {
            return ['weight' => $attributes];
        }

        return $attributes;
    }

    protected function edgeMap(): Arr
    {
        $edges = $this->_data['edges'] ?? null;
        if (!$edges instanceof Arr) {
            $edges = new Arr([]);
            $this->_data['edges'] = $edges;
        }

        return $edges;
    }
}
