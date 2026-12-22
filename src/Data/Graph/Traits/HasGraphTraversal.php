<?php

namespace BlueFission\Data\Graph\Traits;

use BlueFission\Arr;
use BlueFission\Num;

/**
 * HasGraphTraversal
 *
 * Provides weighted shortest-path traversal over a graph adjacency map.
 */
trait HasGraphTraversal
{
    public function shortestPath(string $start, string $end, ?callable $fitnessFunction = null): array
    {
        $nodeNames = $this->nodeMap()->keys();
        if ($nodeNames->isEmpty()) {
            $nodeNames = $this->edgeMap()->keys();
        }

        if ($nodeNames->isEmpty()) {
            return [];
        }

        $fitnessFunction = $fitnessFunction ?? function (array $attributes): float {
            if (Arr::hasKey($attributes, 'weight')) {
                return (float) $attributes['weight'];
            }
            if (Arr::hasKey($attributes, 'cost')) {
                return (float) $attributes['cost'];
            }
            if (Arr::hasKey($attributes, 'distance')) {
                return (float) $attributes['distance'];
            }
            if (Arr::hasKey($attributes, 0) && is_numeric($attributes[0])) {
                return (float) $attributes[0];
            }

            return 1.0;
        };

        $distances = Arr::make();
        $previous = Arr::make();
        $unvisited = Arr::make();

        foreach ($nodeNames as $name) {
            $distances->set($name, PHP_INT_MAX);
            $previous->set($name, null);
            $unvisited->set($name, true);
        }

        if (!$distances->hasKey($start) || !$distances->hasKey($end)) {
            return [];
        }

        $distances->set($start, 0);

        while ($unvisited->count() > 0) {
            $unvisitedArray = $unvisited->val();
            $distanceMap = $distances->val();

            $closest = null;
            $closestDistance = PHP_INT_MAX;

            foreach ($unvisitedArray as $name => $_) {
                if ($distanceMap[$name] < $closestDistance) {
                    $closestDistance = $distanceMap[$name];
                    $closest = $name;
                }
            }

            if ($closest === null) {
                break;
            }

            if ($closest === $end) {
                $path = Arr::make();
                $current = $end;
                $previousMap = $previous->val();

                while ($current !== null) {
                    $path->push($current);
                    $current = $previousMap[$current] ?? null;
                }

                return $path->reverse()->val();
            }

            if ($distanceMap[$closest] === PHP_INT_MAX) {
                break;
            }

            $edges = $this->edgeMap()->get($closest);
            if (!Arr::is($edges)) {
                $edges = [];
            }

            foreach ($edges as $neighbor => $value) {
                if (!$unvisited->hasKey($neighbor)) {
                    continue;
                }

                $attributes = Arr::is($value) ? $value : ['weight' => $value];
                $edgeCost = $fitnessFunction($attributes);
                if ($edgeCost < 0) {
                    continue;
                }

                $alt = Num::make($distanceMap[$closest])->plus($edgeCost)->val();

                if ($alt < ($distanceMap[$neighbor] ?? PHP_INT_MAX)) {
                    $distances->set($neighbor, $alt);
                    $previous->set($neighbor, $closest);
                }
            }

            $unvisited->delete($closest);
        }

        return [];
    }
}
