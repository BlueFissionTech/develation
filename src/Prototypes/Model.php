<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Model describes a representation of a subject or system.
 * Inputs, outputs, assumptions, and limitations are metadata; no inference,
 * fitting, simulation, or prediction engine is implied.
 */
trait Model
{
    public function modelType(?string $type = null): mixed
    {
        $this->prototypeBoot('model');
        $this->kind('model');
        if ($type === null) return (string) $this->prototypeGet('model_type', '');
        return $this->prototypeSet('model_type', trim($type), 'prototypes.model.type_set');
    }

    public function modelInputs(?array $inputs = null): array|static
    {
        if ($inputs === null) return Arr::toArray($this->prototypeGet('model_inputs', []));
        return $this->prototypeSet('model_inputs', $inputs, 'prototypes.model.inputs_set');
    }

    public function modelOutputs(?array $outputs = null): array|static
    {
        if ($outputs === null) return Arr::toArray($this->prototypeGet('model_outputs', []));
        return $this->prototypeSet('model_outputs', $outputs, 'prototypes.model.outputs_set');
    }

    public function assumptions(?array $assumptions = null): array|static
    {
        if ($assumptions === null) return Arr::toArray($this->prototypeGet('model_assumptions', []));
        return $this->prototypeSet('model_assumptions', $assumptions, 'prototypes.model.assumptions_set');
    }

    public function limitations(?array $limitations = null): array|static
    {
        if ($limitations === null) return Arr::toArray($this->prototypeGet('model_limitations', []));
        return $this->prototypeSet('model_limitations', $limitations, 'prototypes.model.limitations_set');
    }
}
