<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Path describes an ordered traversal through addressable positions or nodes.
 * It is a route description, not a graph storage or pathfinding algorithm.
 */
trait Path
{
    public function pathSegments(?array $segments = null): array|static
    {
        $this->prototypeBoot('path');
        $this->kind('path');
        if ($segments === null) return Arr::toArray($this->prototypeGet('path_segments', []));
        return $this->prototypeSet('path_segments', $segments, 'prototypes.path.segments_set');
    }

    public function addPathSegment(mixed $segment): static
    {
        $segments = $this->pathSegments();
        $segments[] = $this->prototypeSnapshotValue($segment);
        return $this->prototypeSet('path_segments', $segments, 'prototypes.path.segment_added');
    }

    public function pathOrigin(mixed $origin = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('path_origin');
        return $this->prototypeSet('path_origin', $this->prototypeSnapshotValue($origin), 'prototypes.path.origin_set');
    }

    public function pathDestination(mixed $destination = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('path_destination');
        return $this->prototypeSet('path_destination', $this->prototypeSnapshotValue($destination), 'prototypes.path.destination_set');
    }
}
