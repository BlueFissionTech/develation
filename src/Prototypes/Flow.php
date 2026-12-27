<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Flow describes movement or transfer through a system.
 * Direction, rate, and endpoints are descriptive; execution and scheduling
 * remain the responsibility of the system that owns the flow.
 */
trait Flow
{
    public function flowSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('flow_source');
        return $this->prototypeSet('flow_source', $this->prototypeSnapshotValue($source), 'prototypes.flow.source_set');
    }

    public function flowTarget(mixed $target = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('flow_target');
        return $this->prototypeSet('flow_target', $this->prototypeSnapshotValue($target), 'prototypes.flow.target_set');
    }

    public function flowDirection(mixed $direction = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('flow_direction');
        return $this->prototypeSet('flow_direction', $this->prototypeSnapshotValue($direction), 'prototypes.flow.direction_set');
    }

    public function flowRate(int|float|null $rate = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('flow_rate');
        return $this->prototypeSet('flow_rate', $rate, 'prototypes.flow.rate_set');
    }

    public function flowMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('flow_metadata', []));
        return $this->prototypeSet('flow_metadata', $metadata, 'prototypes.flow.metadata_set');
    }
}
