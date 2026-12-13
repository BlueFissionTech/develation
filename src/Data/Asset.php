<?php

namespace BlueFission\Data;

use BlueFission\Arr;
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
     * Get or assign the asset's polymorphic payload.
     *
     * The payload may be text, structured data, a media descriptor, or another
     * application-defined value. Storage and interpretation remain external.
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
        return Arr::merge($this->snapshot(), [
            'asset_type' => $this->assetType(),
            'payload' => $this->prototypeSnapshotValue($this->payload()),
        ]);
    }
}
