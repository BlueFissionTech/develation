<?php

namespace BlueFission\Behavioral;

use BlueFission\Collections\Collection;
use InvalidArgumentException;

/**
 * Optional ordered behavioral trace storage.
 *
 * This capability is independent of Behaves' internal execution history.
 */
trait Traceable
{
    protected ?Collection $_ledger = null;
    protected $_traceKeyFormatter = null;

    protected function traceLedger(): Collection
    {
        if (!$this->_ledger instanceof Collection) {
            $this->_ledger = new Collection();
        }
        return $this->_ledger;
    }

    /**
     * Set or retrieve the optional operation-stamp formatter.
     * Callback arguments: operation, unix timestamp, Record, host.
     */
    public function traceKeyFormatter(?callable $formatter = null): mixed
    {
        if (func_num_args() === 0) return $this->_traceKeyFormatter;
        $this->_traceKeyFormatter = $formatter;
        return $this;
    }

    public function recordTrace(
        string $operation,
        mixed $entries = [],
        array $metadata = [],
        ?callable $formatter = null
    ): Record {
        $timestamp = time();
        $record = new Record($operation, $metadata);
        $record->timestamp($timestamp);

        $formatter ??= $this->_traceKeyFormatter;
        $key = $formatter
            ? (string) $formatter($operation, $timestamp, $record, $this)
            : $this->defaultTraceKey($operation, $timestamp);

        if (trim($key) === '') {
            throw new InvalidArgumentException('A trace key formatter must return a non-empty key.');
        }

        $ledger = $this->traceLedger();
        $base = $key;
        $suffix = 1;
        while ($ledger->has($key)) {
            $key = $base . '-' . $suffix++;
        }

        $record->stamp($key);
        if ($entries !== [] && $entries !== null) {
            foreach (is_array($entries) && array_is_list($entries) ? $entries : [$entries] as $entry) {
                $record->add($entry);
            }
        }
        $ledger->add($record, $key);

        return $record;
    }

    /**
     * Select the latest record, a zero-based ordinal (negative from the end),
     * or a ledger key. Null deliberately means the latest record.
     */
    public function trace(int|string|null $selector = null): ?Record
    {
        $ledger = $this->traceLedger();
        if ($selector === null) {
            $last = $ledger->last();
            return $last instanceof Record ? $last : null;
        }

        if (is_string($selector)) {
            $record = $ledger->get($selector);
            return $record instanceof Record ? $record : null;
        }

        $records = array_values($ledger->toArray());
        $index = $selector < 0 ? count($records) + $selector : $selector;
        $record = $records[$index] ?? null;
        return $record instanceof Record ? $record : null;
    }

    /** Return the ordered ledger collection. */
    public function traces(): Collection
    {
        return $this->traceLedger();
    }

    public function traceCount(): int
    {
        return $this->traceLedger()->count();
    }

    /** Export all records, preserving their ledger keys and temporal order. */
    public function traceExport(): array
    {
        $export = [];
        foreach ($this->traceLedger()->toArray() as $key => $record) {
            $export[$key] = [
                'stamp' => $record->stamp(),
                'operation' => $record->operation(),
                'timestamp' => $record->timestamp(),
                'entries' => $record->traceEntries(),
                'statements' => array_map(
                    static fn ($statement) => $statement->toArray(),
                    $record->describe()
                ),
                'metadata' => $record->traceMetadata(),
            ];
        }
        return $export;
    }

    protected function defaultTraceKey(string $operation, int $timestamp): string
    {
        $slug = strtolower(trim($operation));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return ($slug !== '' ? $slug : 'operation') . '-' . $timestamp;
    }
}
