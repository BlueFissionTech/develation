<?php

namespace BlueFission\Behavioral;

use BlueFission\Obj;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Trace;
use BlueFission\Prototypes\Statement;
use BlueFission\Semantics\Classification;
use BlueFission\Semantics\Predicate;
use BlueFission\Semantics\Modality;

/**
 * One ordered, portable unit in a behavioral trace.
 *
 * Entries are retained as snapshot-friendly material and interpreted as
 * Statements when described. A record does not imply causal relationships.
 */
class Record extends Obj
{
    use Proto;
    use Trace;

    public function __construct(string $operation = '', array $metadata = [])
    {
        parent::__construct();
        $this->kind('behavioral-record');
        $this->name($operation);
        $this->traceMetadata($metadata);
    }

    public function operation(?string $operation = null): string|static
    {
        if ($operation === null) return $this->name();
        $this->name($operation);
        return $this;
    }

    public function stamp(?string $stamp = null): string|static
    {
        if ($stamp === null) return (string) $this->property('stamp');
        $this->property('stamp', $stamp);
        return $this;
    }

    public function timestamp(?int $timestamp = null): int|static
    {
        if ($timestamp === null) return (int) $this->property('timestamp');
        $this->property('timestamp', $timestamp);
        return $this;
    }

    public function add(mixed $entry): static
    {
        if ($entry instanceof Statement) {
            $entry = $entry->toArray();
        } elseif (is_string($entry)) {
            $decoded = json_decode($entry, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $entry = $decoded;
            }
        }

        $this->addTraceEntry($entry);
        return $this;
    }

    /**
     * Return ordered Statement objects represented by this record's entries.
     */
    public function describe(): array
    {
        $statements = [];
        foreach ($this->traceEntries() as $entry) {
            if ($entry instanceof Statement) {
                $statements[] = $entry;
                continue;
            }
            if (is_string($entry)) {
                try {
                    $decoded = json_decode($entry, false, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    continue;
                }
                if (!$decoded instanceof \stdClass) continue;
                $entry = get_object_vars($decoded);
            }
            if (is_array($entry)) {
                $statements[] = new Statement($entry);
            }
        }
        return $statements;
    }

    /**
     * Project the record itself as one Statement containing its description.
     */
    public function toStatement(): Statement
    {
        return new Statement([
            'source' => $this,
            'type' => Statement::DECLARATION,
            'primary' => $this->stamp() ?: $this->protoId(),
            'predicate' => Predicate::HAS,
            'focus' => Classification::TRACE,
            'referent' => [
                'operation' => $this->operation(),
                'timestamp' => $this->timestamp(),
                'statements' => $this->describe(),
            ],
            'modality' => Modality::ASSERTION,
        ]);
    }
}

