<?php

namespace BlueFission\\Prototypes;

use BlueFission\\Arr;
use BlueFission\\Semantics\\Attributes\\Prototype as PrototypeTag;
use BlueFission\\Semantics\\Classification;

#[PrototypeTag(Classification::BOUNDARY)]
/**
 * Boundary describes a distinction between scopes or regions.
 * Permeability and rules are descriptive inputs; access decisions are handled
 * by an AccessEvaluator rather than by this structural prototype.
 */
trait Boundary
{
    public function boundaryInside(mixed $inside = null): mixed
    {
        $this->prototypeBoot('boundary');
        $this->kind('boundary');
        if (func_num_args() === 0) return $this->prototypeGet('boundary_inside');
        return $this->prototypeSet('boundary_inside', $this->prototypeSnapshotValue($inside), 'prototypes.boundary.inside_set');
    }

    public function boundaryOutside(mixed $outside = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('boundary_outside');
        return $this->prototypeSet('boundary_outside', $this->prototypeSnapshotValue($outside), 'prototypes.boundary.outside_set');
    }

    public function boundaryPermeability(mixed $permeability = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('boundary_permeability');
        return $this->prototypeSet('boundary_permeability', $this->prototypeSnapshotValue($permeability), 'prototypes.boundary.permeability_set');
    }

    public function boundaryRules(?array $rules = null): array|static
    {
        if ($rules === null) return Arr::toArray($this->prototypeGet('boundary_rules', []));
        return $this->prototypeSet('boundary_rules', $rules, 'prototypes.boundary.rules_set');
    }
}
