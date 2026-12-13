<?php

namespace BlueFission\Data;

use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Artifact;
use BlueFission\Prototypes\Position;
use BlueFission\Prototypes\Collective;

/**
 * Asset
 *
 * A discrete, polymorphic information unit. Its identity and semantic type
 * are independent of the physical medium or storage location carrying it.
 */
class Asset extends Data
{
    use Proto;
    use Artifact;
    use Position;
    use Collective;

    /**
     * @param mixed $config
     */
    public function __construct($config = null)
    {
        parent::__construct($config);
        $this->kind('artifact');
    }

    /**
     * Get or assign the asset's semantic content type.
     *
     * @param string|null $type
     * @return mixed
     */
    public function assetType(?string $type = null): mixed
    {
        if ($type === null) {
            return (string) $this->prototypeGet('asset_type', 'generic');
        }

        return $this->prototypeSet('asset_type', trim($type), 'data.asset.type_set');
    }

    /**
     * Keep the carrier's kind as artifact while retaining collective semantics.
     *
     * @param string|null $kind
     * @return mixed
     */
    public function collectiveKind(?string $kind = null): mixed
    {
        if ($kind === null) {
            return (string) $this->prototypeGet('collective_kind', 'collective');
        }

        return $this->prototypeSet('collective_kind', trim($kind), 'prototypes.collective.kind_set');
    }

    /**
     * Get or assign the asset's polymorphic payload.
     *
     * @param mixed $payload
     * @return mixed
     */
    public function payload(mixed $payload = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('payload');
        }

        return $this->prototypeSet('payload', $payload, 'data.asset.payload_set');
    }

    /**
     * Return the asset's canonical data representation.
     *
     * @return array<string, mixed>
     */
    public function assetSnapshot(): array
    {
        $snapshot = $this->snapshot();
        $snapshot['asset_type'] = $this->assetType();
        $snapshot['payload'] = $this->prototypeSnapshotValue($this->payload());

        return $snapshot;
    }
}
