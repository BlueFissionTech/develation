<?php

namespace BlueFission\Prototypes;

/**
 * Load describes demand or burden placed on a resource or system.
 * Capacity and utilization remain contextual values supplied by consumers.
 */
trait Load
{
    public function loadAmount(mixed $amount = null): mixed
    {
        $this->prototypeBoot('load');
        $this->kind('load');
        if (func_num_args() === 0) return $this->prototypeGet('load_amount');
        return $this->prototypeSet('load_amount', $this->prototypeSnapshotValue($amount), 'prototypes.load.amount_set');
    }

    public function loadCapacity(mixed $capacity = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('load_capacity');
        return $this->prototypeSet('load_capacity', $this->prototypeSnapshotValue($capacity), 'prototypes.load.capacity_set');
    }

    public function loadUtilization(mixed $utilization = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('load_utilization');
        return $this->prototypeSet('load_utilization', $this->prototypeSnapshotValue($utilization), 'prototypes.load.utilization_set');
    }

    public function loadSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('load_source');
        return $this->prototypeSet('load_source', $this->prototypeSnapshotValue($source), 'prototypes.load.source_set');
    }
}
