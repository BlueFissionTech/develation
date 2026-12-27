<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Trace is an ordered record of observations or transitions.
 * It preserves sequence and source references without prescribing a logging
 * backend, retention policy, or causal interpretation.
 */
trait Trace
{
    public function traceEntries(): array
    {
        $this->prototypeBoot('trace');
        $this->kind('trace');
        return Arr::toArray($this->prototypeGet('trace_entries', []));
    }

    public function addTraceEntry(mixed $entry): static
    {
        $entries = $this->traceEntries();
        $entries[] = $this->prototypeSnapshotValue($entry);
        return $this->prototypeSet('trace_entries', $entries, 'prototypes.trace.entry_added');
    }

    public function traceSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('trace_source');
        return $this->prototypeSet('trace_source', $this->prototypeSnapshotValue($source), 'prototypes.trace.source_set');
    }

    public function traceMetadata(?array $metadata = null): array|static
    {
        if ($metadata === null) return Arr::toArray($this->prototypeGet('trace_metadata', []));
        return $this->prototypeSet('trace_metadata', $metadata, 'prototypes.trace.metadata_set');
    }
}
