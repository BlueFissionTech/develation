<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Region describes an extent within a reference basis.
 * It may be spatial, temporal, conceptual, or otherwise domain-relative.
 */
trait Region
{
    public function regionBasis(mixed $basis = null): mixed
    {
        $this->prototypeBoot('region');
        $this->kind('region');
        if (func_num_args() === 0) return $this->prototypeGet('region_basis');
        return $this->prototypeSet('region_basis', $this->prototypeSnapshotValue($basis), 'prototypes.region.basis_set');
    }

    public function regionExtent(mixed $extent = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('region_extent');
        return $this->prototypeSet('region_extent', $this->prototypeSnapshotValue($extent), 'prototypes.region.extent_set');
    }

    public function regionConstraints(?array $constraints = null): array|static
    {
        if ($constraints === null) return Arr::toArray($this->prototypeGet('region_constraints', []));
        return $this->prototypeSet('region_constraints', $constraints, 'prototypes.region.constraints_set');
    }
}
