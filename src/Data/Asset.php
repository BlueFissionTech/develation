<?php

namespace BlueFission\Data;

use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Artifact;
use BlueFission\Prototypes\Position;
use BlueFission\Prototypes\Collective;
use BlueFission\Str;
use DateTimeImmutable;
use DateTimeInterface;

class Asset extends Data
{
    use Proto;
    use Artifact;
    use Position;
    use Collective;

    public function __construct($config = null)
    {
        parent::__construct($config);
        $this->kind('artifact');
    }

    public function assetType(?string $type = null): mixed
    {
        if ($type === null) {
            return (string) $this->prototypeGet('asset_type', 'generic');
        }

        return $this->prototypeSet('asset_type', Str::trim($type), 'data.asset.type_set');
    }

    public function collectiveKind(?string $kind = null): mixed
    {
        if ($kind === null) {
            return (string) $this->prototypeGet('collective_kind', 'collective');
        }

        return $this->prototypeSet('collective_kind', Str::trim($kind), 'prototypes.collective.kind_set');
    }

    /**
     * Payload may be embedded content, a reference, or a generated value.
     * Its interpretation belongs to the separate representation descriptor.
     */
    public function payload(mixed $payload = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('payload');
        }

        return $this->prototypeSet('payload', $payload, 'data.asset.payload_set');
    }

    /** Determine whether a payload has been assigned, including explicit null. */
    public function hasPayload(): bool
    {
        return $this->_data->hasKey('payload');
    }

    /**
     * Get or replace the descriptor for how this asset is represented.
     * Representation describes access and encoding, not the payload itself.
     *
     * @return array<string, mixed>|static
     */
    public function representation(?array $representation = null): array|static
    {
        if ($representation === null) {
            return $this->prototypeGet('representation', []);
        }

        return $this->prototypeSet('representation', $representation, 'data.asset.representation_set');
    }

    public function representationOption(string $name, mixed $value = null): mixed
    {
        $representation = $this->representation();

        if (func_num_args() === 1) {
            return $representation[$name] ?? null;
        }

        $representation[$name] = $this->prototypeSnapshotValue($value);
        $this->representation($representation);

        return $this;
    }

    /**
     * Get or replace provenance: origin and transformations relevant to the
     * identity of this information, distinct from general object history.
     *
     * @return array<string, mixed>|static
     */
    public function provenance(?array $provenance = null): array|static
    {
        if ($provenance === null) {
            return $this->prototypeGet('provenance', []);
        }

        return $this->prototypeSet('provenance', $provenance, 'data.asset.provenance_set');
    }

    public function recordProvenance(
        string $action,
        mixed $source = null,
        array $meta = [],
        ?DateTimeInterface $at = null
    ): static {
        $provenance = $this->provenance();
        $provenance['records'] = $provenance['records'] ?? [];
        $provenance['records'][] = [
            'action' => Str::trim($action),
            'source' => $this->prototypeSnapshotValue($source),
            'at' => ($at ?? new DateTimeImmutable())->format(DateTimeInterface::ATOM),
            'meta' => $this->prototypeSnapshotValue($meta),
        ];

        return $this->provenance($provenance);
    }

    /** Return the canonical, portable representation of this asset. */
    public function assetSnapshot(): array
    {
        $snapshot = $this->snapshot();
        $snapshot['asset_type'] = $this->assetType();
        $snapshot['payload'] = $this->prototypeSnapshotValue($this->payload());
        $snapshot['has_payload'] = $this->hasPayload();
        $snapshot['representation'] = $this->prototypeSnapshotValue($this->representation());
        $snapshot['provenance'] = $this->prototypeSnapshotValue($this->provenance());

        return $snapshot;
    }
}
