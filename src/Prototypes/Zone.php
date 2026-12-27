<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Zone describes a named or classified subdivision of a larger context.
 * It may reference a Region but is not required to be geometrically bounded.
 */
trait Zone
{
    public function zoneName(?string $name = null): mixed
    {
        $this->prototypeBoot('zone');
        $this->kind('zone');
        if ($name === null) return (string) $this->prototypeGet('zone_name', '');
        return $this->prototypeSet('zone_name', trim($name), 'prototypes.zone.name_set');
    }

    public function zoneRegion(mixed $region = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('zone_region');
        return $this->prototypeSet('zone_region', $this->prototypeSnapshotValue($region), 'prototypes.zone.region_set');
    }

    public function zoneMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('zone_metadata', []));
        return $this->prototypeSet('zone_metadata', $metadata, 'prototypes.zone.metadata_set');
    }
}
