<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Lattice records a structured set of elements and relations.
 * It is optional and does not replace Domain membership or the Graph API.
 */
trait Lattice
{
    public function latticeElements(?array $elements = null): array|static
    {
        $this->prototypeBoot('lattice');
        $this->kind('lattice');
        if ($elements === null) return Arr::toArray($this->prototypeGet('lattice_elements', []));
        return $this->prototypeSet('lattice_elements', $elements, 'prototypes.lattice.elements_set');
    }

    public function latticeRelations(?array $relations = null): array|static
    {
        if ($relations === null) return Arr::toArray($this->prototypeGet('lattice_relations', []));
        return $this->prototypeSet('lattice_relations', $relations, 'prototypes.lattice.relations_set');
    }

    public function latticeMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('lattice_metadata', []));
        return $this->prototypeSet('lattice_metadata', $metadata, 'prototypes.lattice.metadata_set');
    }
}
