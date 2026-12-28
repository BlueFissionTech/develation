<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;
use BlueFission\Val;

/**
 * Signal describes a communicated change or observation.
 * It stores descriptive payload and provenance; delivery and interpretation
 * belong to the receiving system.
 */
trait Signal
{
    public function signalPayload(mixed $payload = null): mixed
    {
        $this->prototypeBoot('signal');
        $this->kind('signal');
        if (func_num_args() === 0) return $this->prototypeGet('signal_payload');
        return $this->prototypeSet('signal_payload', $payload, 'prototypes.signal.payload_set');
    }

    public function signalSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('signal_source');
        return $this->prototypeSet('signal_source', $source, 'prototypes.signal.source_set');
    }

    public function signalChannel(?string $channel = null): mixed
    {
        if ($channel === null) return (string) $this->prototypeGet('signal_channel', '');
        return $this->prototypeSet('signal_channel', trim($channel), 'prototypes.signal.channel_set');
    }

    public function signalStrength(int|float|null $strength = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('signal_strength');
        return $this->prototypeSet('signal_strength', $strength, 'prototypes.signal.strength_set');
    }

    public function signalMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('signal_metadata', []));
        return $this->prototypeSet('signal_metadata', $metadata, 'prototypes.signal.metadata_set');
    }

    /**
     * Return a portable signal snapshot. Live payload access preserves the
     * original value and object identity; normalization happens only here.
     */
    public function signalSnapshot(): array
    {
        return [
            'payload' => $this->prototypeSnapshotValue($this->signalPayload()),
            'source' => $this->prototypeSnapshotValue($this->signalSource()),
            'channel' => $this->signalChannel(),
            'strength' => $this->signalStrength(),
            'metadata' => $this->signalMetadata(),
        ];
    }
}
