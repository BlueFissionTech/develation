<?php

namespace BlueFission\\Prototypes;

use BlueFission\\Arr;
use BlueFission\\Str;
use BlueFission\\Val;

/**
 * Basis defines the reference system in which a Position is interpreted.
 *
 * It records dimensions, units, origin, orientation, and metadata without
 * prescribing a coordinate algebra or physical interpretation.
 */
trait Basis
{
    public function basisName(?string $name = null): mixed
    {
        $this->prototypeBoot('basis');
        $this->kind('basis');
        if (Val::isNull($name)) {
            return (string) $this->prototypeGet('basis_name', '');
        }
        return $this->prototypeSet('basis_name', Str::trim($name), 'prototypes.basis.name_set');
    }

    public function basisDimensions(?array $dimensions = null): array|static
    {
        if ($dimensions === null) {
            return Arr::toArray($this->prototypeGet('basis_dimensions', []));
        }
        return $this->prototypeSet('basis_dimensions', $dimensions, 'prototypes.basis.dimensions_set');
    }

    public function basisDimension(string $name, mixed $definition = null): mixed
    {
        $dimensions = $this->basisDimensions();
        if (func_num_args() === 1) {
            return $dimensions[$name] ?? null;
        }
        $dimensions[$name] = $this->prototypeSnapshotValue($definition);
        return $this->prototypeSet('basis_dimensions', $dimensions, 'prototypes.basis.dimension_set');
    }

    public function origin(mixed $origin = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('basis_origin');
        }
        return $this->prototypeSet('basis_origin', $this->prototypeSnapshotValue($origin), 'prototypes.basis.origin_set');
    }

    public function orientation(mixed $orientation = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('basis_orientation');
        }
        return $this->prototypeSet('basis_orientation', $this->prototypeSnapshotValue($orientation), 'prototypes.basis.orientation_set');
    }

    public function basisMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) {
            return Arr::toArray($this->prototypeGet('basis_metadata', []));
        }
        return $this->prototypeSet('basis_metadata', $metadata, 'prototypes.basis.metadata_set');
    }
}
