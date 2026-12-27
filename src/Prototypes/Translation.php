<?php

namespace BlueFission\Prototypes;

/**
 * Translation is a positional displacement, distinct from a general
 * Transformation that may change basis, scale, orientation, or representation.
 */
trait Translation
{
    public function translationDelta(?array $delta = null): array|static
    {
        $this->prototypeBoot('translation');
        $this->kind('translation');
        if ($delta === null) return \BlueFission\Arr::toArray($this->prototypeGet('translation_delta', []));
        return $this->prototypeSet('translation_delta', $delta, 'prototypes.translation.delta_set');
    }

    public function translationBasis(mixed $basis = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('translation_basis');
        return $this->prototypeSet('translation_basis', $this->prototypeSnapshotValue($basis), 'prototypes.translation.basis_set');
    }

    public function translationOrigin(mixed $origin = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('translation_origin');
        return $this->prototypeSet('translation_origin', $this->prototypeSnapshotValue($origin), 'prototypes.translation.origin_set');
    }
}
