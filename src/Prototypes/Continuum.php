<?php

namespace BlueFission\Prototypes;

/**
 * Continuum describes an ordered or bounded extent.
 * Bounds and inclusivity are metadata; interpolation and measurement are
 * supplied by a domain-specific implementation.
 */
trait Continuum
{
    public function continuumLower(mixed $lower = null): mixed
    {
        $this->prototypeBoot('continuum');
        $this->kind('continuum');
        if (func_num_args() === 0) return $this->prototypeGet('continuum_lower');
        return $this->prototypeSet('continuum_lower', $this->prototypeSnapshotValue($lower), 'prototypes.continuum.lower_set');
    }

    public function continuumUpper(mixed $upper = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('continuum_upper');
        return $this->prototypeSet('continuum_upper', $this->prototypeSnapshotValue($upper), 'prototypes.continuum.upper_set');
    }

    public function continuumUnit(?string $unit = null): mixed
    {
        if ($unit === null) return (string) $this->prototypeGet('continuum_unit', '');
        return $this->prototypeSet('continuum_unit', trim($unit), 'prototypes.continuum.unit_set');
    }

    public function continuumBounds(?array $bounds = null): array|static
    {
        if ($bounds === null) return \BlueFission\Arr::toArray($this->prototypeGet('continuum_bounds', ['lower_inclusive' => true, 'upper_inclusive' => true]));
        return $this->prototypeSet('continuum_bounds', $bounds, 'prototypes.continuum.bounds_set');
    }
}
