<?php

namespace BlueFission\Data\Graph\Traits;

use BlueFission\Arr;
use BlueFission\DevElation as Dev;

/**
 * LoadsGraph
 *
 * Imports an adjacency-map representation into a graph-like carrier.
 */
trait LoadsGraph
{
    public function load(array $graph): void
    {
        $graph = Dev::apply('_in', $graph);
        foreach ($graph as $from => $edges) {
            $this->ensureNode((string) $from);
            $edges = Arr::toArray($edges);

            foreach ($edges as $to => $attributes) {
                if (!Arr::is($attributes)) {
                    $attributes = ['weight' => $attributes];
                }

                $this->connect((string) $from, (string) $to, $attributes);
            }
        }
    }
}
