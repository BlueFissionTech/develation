<?php

namespace BlueFission\Prototypes;

/**
 * Value describes a measured, assigned, or otherwise represented quantity.
 * The carrier preserves units and uncertainty but does not impose a universal
 * scale, valuation policy, or conversion system.
 */
trait Value
{
    public function valueAmount(mixed $amount = null): mixed
    {
        $this->prototypeBoot('value');
        $this->kind('value');
        if (func_num_args() === 0) return $this->prototypeGet('value_amount');
        return $this->prototypeSet('value_amount', $this->prototypeSnapshotValue($amount), 'prototypes.value.amount_set');
    }

    public function valueUnit(?string $unit = null): mixed
    {
        if ($unit === null) return (string) $this->prototypeGet('value_unit', '');
        return $this->prototypeSet('value_unit', trim($unit), 'prototypes.value.unit_set');
    }

    public function valueScale(mixed $scale = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('value_scale');
        return $this->prototypeSet('value_scale', $this->prototypeSnapshotValue($scale), 'prototypes.value.scale_set');
    }

    public function valueUncertainty(mixed $uncertainty = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('value_uncertainty');
        return $this->prototypeSet('value_uncertainty', $this->prototypeSnapshotValue($uncertainty), 'prototypes.value.uncertainty_set');
    }

    public function valueProvenance(mixed $provenance = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('value_provenance');
        return $this->prototypeSet('value_provenance', $this->prototypeSnapshotValue($provenance), 'prototypes.value.provenance_set');
    }
}
