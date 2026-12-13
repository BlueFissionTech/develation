<?php

namespace BlueFission\Data\Graph\Traits;

use BlueFission\Arr;
use BlueFission\DevElation as Dev;
use BlueFission\Behavioral\Behaviors\Event;

/**
 * HasGraphEdges
 *
 * Provides graph-level edge creation and adjacency lookup.
 */
trait HasGraphEdges
{
    public function connect(string $from, string $to, array $attributes = [], ?bool $directed = null): void
    {
        $edge = [
            'from' => $from,
            'to' => $to,
            'attributes' => Arr::toArray($attributes),
        ];
        $edge = Dev::apply('_connect', $edge);
        $edge = Arr::toArray($edge);
        $edge = Arr::merge([
            'from' => $from,
            'to' => $to,
            'attributes' => Arr::toArray($attributes),
        ], $edge);

        $fromNode = $this->ensureNode((string) $edge['from']);
        $toNode = $this->ensureNode((string) $edge['to']);

        $attributes = Arr::toArray($edge['attributes'] ?? []);
        $fromNode->addEdge($toNode->getName(), $attributes);
        $this->edgeMap()->set($fromNode->getName(), $fromNode->edges());

        if ($this->isUndirected($directed)) {
            $toNode->addEdge($fromNode->getName(), $attributes);
            $this->edgeMap()->set($toNode->getName(), $toNode->edges());
        }

        $this->dispatch(Event::ITEM_ADDED, ['edge' => $edge]);
        $this->dispatch(Event::CHANGE, ['edge' => $edge]);
        Dev::do('_edge_added', [$edge, $this]);
    }

    public function neighbors(string $id): array
    {
        $edges = $this->edgeMap()->get($id);
        if (!Arr::is($edges)) {
            return [];
        }

        return Arr::keys($edges);
    }

    public function edgeAttributes(string $from, string $to): ?array
    {
        $edges = $this->edgeMap()->get($from);
        if (!Arr::is($edges) || !Arr::hasKey($edges, $to)) {
            return null;
        }

        $attributes = $edges[$to];
        if (!Arr::is($attributes)) {
            return ['weight' => $attributes];
        }

        return $attributes;
    }

    public function getEdgeAttributes(string $from, string $to): ?array
    {
        return $this->edgeAttributes($from, $to);
    }

    protected function isUndirected(?bool $directed): bool
    {
        return $directed === null ? !$this->directed : !$directed;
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
