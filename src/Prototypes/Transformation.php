<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Transformation describes a mapping between reference positions or bases.
 * It records the mapping contract and isn't responsible for executing and inferring
 * the mapping.
 */
trait Transformation
{
    public function transformationFrom(mixed $from = null): mixed
    {
        $this->prototypeBoot('transformation');
        $this->kind('transformation');
        if (func_num_args() === 0) return $this->prototypeGet('transformation_from');
        return $this->prototypeSet('transformation_from', $this->prototypeSnapshotValue($from), 'prototypes.transformation.from_set');
    }

    public function transformationTo(mixed $to = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('transformation_to');
        return $this->prototypeSet('transformation_to', $this->prototypeSnapshotValue($to), 'prototypes.transformation.to_set');
    }

    public function transformationMapping(?array $mapping = null): array|static
    {
        if ($mapping === null) return Arr::toArray($this->prototypeGet('transformation_mapping', []));
        return $this->prototypeSet('transformation_mapping', $mapping, 'prototypes.transformation.mapping_set');
    }

    public function transformationMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('transformation_metadata', []));
        return $this->prototypeSet('transformation_metadata', $metadata, 'prototypes.transformation.metadata_set');
    }
}
