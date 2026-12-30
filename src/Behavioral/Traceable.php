<?php

namespace BlueFission\Behavioral;

use BlueFission\Collections\Collection;
use BlueFission\Prototypes\Statement;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\State;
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
    protected ?Record $_traceParent = null;
    protected array $_traceStartedAt = [];
    protected array $_traceChildren = [];
    protected array $_activeTraces = [];
    protected bool $_traceObserversInitialized = false;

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
        $metadata['started_at'] ??= microtime(true);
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


    /**
     * Set or retrieve the parent lifecycle record used to correlate nested
     * work. The relationship is explicit; no global trace context is assumed.
     */
    public function traceParent(?Record $parent = null): mixed
    {
        if (func_num_args() === 0) return $this->_traceParent;
        $this->_traceParent = $parent;
        return $this;
    }

    /**
     * Observe common dispatcher lifecycle notifications while a trace span is
     * active. Only compact event descriptors are retained; arbitrary event
     * payloads are deliberately not copied into the ledger.
     */
    public function observeTraceBehaviors(array $behaviors = []): static
    {
        if ($this->_traceObserversInitialized || !method_exists($this, 'when')) return $this;
        $this->_traceObserversInitialized = true;

        $behaviors = $behaviors ?: [
            Action::RUN,
            Action::START,
            Action::STOP,
            Action::CONNECT,
            Action::DISCONNECT,
            Action::PROCESS,
            Action::SEND,
            Action::RECEIVE,
            Action::READ,
            State::STATE_CHANGING,
            State::ACTION_COMPLETED,
            State::ERROR_STATE,
            Event::ACTION_INITIATED,
            Event::ACTION_PERFORMED,
            Event::ACTION_FAILED,
            Event::STATE_CHANGED,
            Event::ERROR,
            Event::EXCEPTION,
            Event::STARTED,
            Event::STOPPED,
            Event::COMPLETE,
            Event::SUCCESS,
            Event::FAILURE,
            Event::CONNECTED,
            Event::DISCONNECTED,
            Event::SENT,
            Event::RECEIVED,
        ];

        foreach (array_unique($behaviors) as $name) {
            $this->when($name, function ($behavior, $arguments = null): void {
                $record = $this->traceActive();
                if (!$record instanceof Record) return;

                $eventName = is_object($behavior) && method_exists($behavior, 'name')
                    ? $behavior->name()
                    : (string)$behavior;
                $data = [];
                if (is_array($arguments)) {
                    $meta = $arguments[0] ?? null;
                    if (is_object($meta) && isset($meta->data) && is_array($meta->data)) {
                        foreach (['stage', 'operation', 'action', 'from', 'to'] as $key) {
                            if (array_key_exists($key, $meta->data)) $data[$key] = $meta->data[$key];
                        }
                    }
                } elseif (is_object($arguments) && isset($arguments->data) && is_array($arguments->data)) {
                    foreach (['stage', 'operation', 'action', 'from', 'to'] as $key) {
                        if (array_key_exists($key, $arguments->data)) $data[$key] = $arguments->data[$key];
                    }
                }

                $record->add(new Statement([
                    'subject' => static::class,
                    'predicate' => str_starts_with($eventName, 'Do') ? 'performed' : 'observed',
                    'object' => ['behavior' => $eventName, 'context' => $data],
                    'modality' => 'assertion',
                ]));
            });
        }

        return $this;
    }

    /** Return the most recently begun span that has not yet completed. */
    public function traceActive(): ?Record
    {
        if ($this->_activeTraces === []) return null;
        return end($this->_activeTraces) ?: null;
    }

    /** Register a traceable child and correlate its next span with this host. */
    public function traceChild(object $child): static
    {
        if ($child === $this || !method_exists($child, 'traceExport')) return $this;
        $this->_traceChildren[spl_object_id($child)] = $child;
        if (method_exists($child, 'traceParent')) {
            $parent = $this->traceActive();
            if ($parent instanceof Record) $child->traceParent($parent);
        }
        return $this;
    }

    /** Return explicitly registered traceable child objects. */
    public function traceChildren(): array
    {
        return array_values($this->_traceChildren);
    }

    /**
     * Begin a request/command span. Request content is represented as a
     * Statement when possible; callers remain responsible for excluding
     * credentials and other sensitive payloads.
     */
    public function beginTrace(string $operation, mixed $request = null, array $metadata = []): Record
    {
        $parent = $this->traceActive() ?? $this->_traceParent;
        if ($parent instanceof Record) {
            $metadata['parent_stamp'] = $parent->stamp();
            $metadata['parent_operation'] = $parent->operation();
        }

        $record = $this->recordTrace($operation, [], $metadata);
        $record->traceSource(static::class);
        $this->_traceStartedAt[spl_object_id($record)] = microtime(true);
        $this->_activeTraces[spl_object_id($record)] = $record;

        if ($request !== null) {
            $record->add($request instanceof Statement ? $request : new Statement([
                'subject' => static::class,
                'predicate' => 'receives',
                'object' => $request,
                'modality' => 'assertion',
            ]));
        }

        if ($parent instanceof Record) {
            $parent->add(new Statement([
                'subject' => $parent->stamp(),
                'predicate' => 'contains',
                'object' => ['trace' => $record->stamp(), 'operation' => $record->operation(), 'source' => static::class],
                'modality' => 'assertion',
            ]));
        }

        return $record;
    }

    /**
     * Complete a span with response evidence and outcome metadata.
     * Completion is explicit so asynchronous work can finish at its actual
     * lifecycle boundary rather than when a start method returns.
     */
    public function completeTrace(
        Record $record,
        mixed $response = null,
        array $metadata = [],
        ?\Throwable $failure = null
    ): Record {
        if ($response !== null) {
            $record->add($response instanceof Statement ? $response : new Statement([
                'subject' => static::class,
                'predicate' => 'returns',
                'object' => $response,
                'modality' => 'assertion',
            ]));
        }

        $started = $this->_traceStartedAt[spl_object_id($record)] ?? null;
        $metadata['completed_at'] = microtime(true);
        if ($started !== null) {
            $metadata['duration_ms'] = round((microtime(true) - $started) * 1000, 3);
            unset($this->_traceStartedAt[spl_object_id($record)]);
        }
        $metadata['outcome'] = $failure ? 'failure' : ($metadata['outcome'] ?? 'completed');
        if ($failure) {
            $metadata['exception'] = get_class($failure);
            $metadata['error'] = $failure->getMessage();
        }

        $record->traceMetadata(array_merge($record->traceMetadata(), $metadata));
        unset($this->_activeTraces[spl_object_id($record)]);
        return $record;
    }

    /**
     * Aggregate records from this host and explicitly supplied traceable
     * descendants. A flat result is chronological; tree mode groups each
     * host's records under its host descriptor.
     */
    public function traceAggregate(iterable $children = [], bool $hierarchical = false): array
    {
        $roots = [];
        foreach ($children as $child) $roots[] = $child;
        if ($roots === []) $roots = $this->traceChildren();

        $visited = [];
        $walk = function ($host) use (&$walk, &$visited): ?array {
            if (!is_object($host) || !method_exists($host, 'traceExport')) return null;
            $id = spl_object_id($host);
            if (isset($visited[$id])) return null;
            $visited[$id] = true;

            $node = [
                'host' => get_class($host),
                'records' => $host->traceExport(),
                'children' => [],
            ];
            if (method_exists($host, 'traceChildren')) {
                foreach ($host->traceChildren() as $child) {
                    $nested = $walk($child);
                    if ($nested !== null) $node['children'][] = $nested;
                }
            }
            return $node;
        };

        $tree = $walk($this);
        if ($tree === null) return [];
        foreach ($roots as $child) {
            $nested = $walk($child);
            if ($nested !== null) $tree['children'][] = $nested;
        }
        if ($hierarchical) return $tree;

        $flat = [];
        $flatten = function (array $node) use (&$flatten, &$flat): void {
            foreach ($node['records'] as $key => $record) {
                $record['host'] = $node['host'];
                $record['key'] = $key;
                $flat[] = $record;
            }
            foreach ($node['children'] as $child) $flatten($child);
        };
        $flatten($tree);
        usort($flat, static fn ($a, $b) => (($a['metadata']['started_at'] ?? $a['timestamp']) <=> ($b['metadata']['started_at'] ?? $b['timestamp'])) ?: strcmp($a['key'], $b['key']));
        return $flat;
    }

    /**
     * Aggregate the descendant spans belonging to one root request Record.
     * Parent stamps are followed recursively through the explicitly registered
     * child graph, preventing unrelated requests on long-lived services from
     * being mixed into the selected request.
     */
    public function traceRequestAggregate(Record $root, bool $hierarchical = false): array
    {
        $rootExport = [
            'stamp' => $root->stamp(),
            'operation' => $root->operation(),
            'timestamp' => $root->timestamp(),
            'entries' => $root->traceEntries(),
            'statements' => array_map(
                static fn ($statement) => $statement->toArray(),
                $root->describe()
            ),
            'metadata' => $root->traceMetadata(),
        ];

        $rootRecords = [$root->stamp() => $rootExport];
        $rootStamps = [$root->stamp()];
        $ownRecords = $this->traceExport();
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($ownRecords as $key => $record) {
                if (isset($rootRecords[$key])) continue;
                if (!in_array($record['metadata']['parent_stamp'] ?? null, $rootStamps, true)) continue;
                $rootRecords[$key] = $record;
                $rootStamps[] = $record['stamp'];
                $changed = true;
            }
        }

        $visited = [];
        $walk = function ($host, array $parentStamps) use (&$walk, &$visited): array {
            $id = spl_object_id($host);
            if (isset($visited[$id])) return [];
            $visited[$id] = true;

            $records = [];
            $stamps = $parentStamps;
            $allRecords = $host->traceExport();
            $changed = true;
            while ($changed) {
                $changed = false;
                foreach ($allRecords as $key => $record) {
                    if (isset($records[$key])) continue;
                    if (!in_array($record['metadata']['parent_stamp'] ?? null, $stamps, true)) continue;
                    $records[$key] = $record;
                    $stamps[] = $record['stamp'];
                    $changed = true;
                }
            }

            $children = [];
            if ($stamps !== [] && method_exists($host, 'traceChildren')) {
                foreach ($host->traceChildren() as $child) {
                    if (!method_exists($child, 'traceExport')) continue;
                    $nested = $walk($child, $stamps);
                    if ($nested !== []) $children[] = $nested;
                }
            }

            return ['host' => get_class($host), 'records' => $records, 'children' => $children];
        };

        $tree = [
            'host' => static::class,
            'records' => $rootRecords,
            'children' => [],
        ];
        foreach ($this->traceChildren() as $child) {
            if (!method_exists($child, 'traceExport')) continue;
            $nested = $walk($child, $rootStamps);
            if ($nested !== [] && ($nested['records'] !== [] || $nested['children'] !== [])) {
                $tree['children'][] = $nested;
            }
        }

        if ($hierarchical) return $tree;

        $flat = [];
        $flatten = function (array $node) use (&$flatten, &$flat): void {
            foreach ($node['records'] as $key => $record) {
                $record['host'] = $node['host'];
                $record['key'] = $key;
                $flat[] = $record;
            }
            foreach ($node['children'] as $child) $flatten($child);
        };
        $flatten($tree);
        usort($flat, static fn ($a, $b) => (($a['metadata']['started_at'] ?? $a['timestamp']) <=> ($b['metadata']['started_at'] ?? $b['timestamp'])) ?: strcmp($a['key'], $b['key']));
        return $flat;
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
