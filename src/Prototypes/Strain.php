<?php

namespace BlueFission\Prototypes;

/**
 * Strain describes stress or deformation under a load or condition.
 * It is distinct from load: load is applied demand; strain is a response or
 * resulting condition observed in a subject or system.
 */
trait Strain
{
    public function strainMagnitude(mixed $magnitude = null): mixed
    {
        $this->prototypeBoot('strain');
        $this->kind('strain');
        if (func_num_args() === 0) return $this->prototypeGet('strain_magnitude');
        return $this->prototypeSet('strain_magnitude', $this->prototypeSnapshotValue($magnitude), 'prototypes.strain.magnitude_set');
    }

    public function strainSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('strain_source');
        return $this->prototypeSet('strain_source', $this->prototypeSnapshotValue($source), 'prototypes.strain.source_set');
    }

    public function strainThreshold(mixed $threshold = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('strain_threshold');
        return $this->prototypeSet('strain_threshold', $this->prototypeSnapshotValue($threshold), 'prototypes.strain.threshold_set');
    }

    public function strainEffects(?array $effects = null): array|static
    {
        if ($effects === null) return \BlueFission\Arr::toArray($this->prototypeGet('strain_effects', []));
        return $this->prototypeSet('strain_effects', $effects, 'prototypes.strain.effects_set');
    }
}
