<?php

namespace BlueFission\Utils;

use BlueFission\Arr;
use BlueFission\Data\Storage\Storage;
use BlueFission\Behavioral\Behavioral;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\DevElation as Dev;

class Mem
{
    protected static $pool = [];
    protected static $audit = [];
    protected static $threshold = 300; // Time in seconds to keep unused objects
    protected static $storage;
    protected static $id_key = 'memory_pool_id';
    public const SLEEPING = 'SLEEPING'; // Placeholder for sleeping objects
    private const WRITE_PENDING = 'Mem sleep write pending.';

    public static function setStorage(Storage $storage)
    {
        self::$storage = $storage;
    }

    public static function register($object, $id = null)
    {
        $id = $id ?: spl_object_hash($object);
        self::$pool[$id] = $object;
        self::$audit[$id] = ['time' => microtime(true), 'used' => false];
    }

    private static function store($id, $object)
    {
        if (self::$storage) {
            $serializedData = serialize($object);

            self::$storage->clear();
            self::$storage->{self::$id_key} = $id;
            self::$storage->data = $serializedData;
            // status() is append-only. Mask any earlier success before asking
            // this write to provide fresh confirmation.
            self::$storage->status(self::WRITE_PENDING);
            self::$storage->write();
            if (self::$storage->status() !== Storage::STATUS_SUCCESS) {
                throw new \RuntimeException('Memory object could not be stored.');
            }
        }
    }

    private static function retrieve($id)
    {
        if (self::$storage) {
            self::$storage->{self::$id_key} = $id;
            $serializedData = self::$storage->read()->data;
            self::$storage->delete();
            return unserialize($serializedData);
        }
        return null;
    }

    public static function unregister($id)
    {
        if (Arr::hasKey(self::$pool, $id)) {
            unset(self::$pool[$id]);
            unset(self::$audit[$id]);
        }
    }

    public static function threshold($seconds)
    {
        self::$threshold = $seconds;
    }

    public static function get($id)
    {
        if (Arr::hasKey(self::$pool, $id) && self::$pool[$id] !== self::SLEEPING) {
            self::$audit[$id]['used'] = true;
            return self::$pool[$id];
        }
        return null;
    }

    public static function flush()
    {
        $currentTime = microtime(true);

        foreach (self::$audit as $id => $info) {
            if (!$info['used'] && ($currentTime - $info['time'] > self::$threshold)) {
                self::unregister($id);
            }
        }

        gc_collect_cycles();
    }

    public static function assess()
    {
        // iterate through objects, if they implmenet Behavioral and are IDLE, then mark them as unused
        foreach (self::$pool as $id => $object) {
            if ($object instanceof Behavioral && $object->is(State::IDLE)) {
                self::$audit[$id]['used'] = false;
            }
        }
    }

    public static function audit()
    {
        $unused = [];
        foreach (self::$audit as $id => $info) {
            if (!$info['used']) {
                $unused[$id] = $info;
            }
        }
        self::assess();
        return $unused;
    }

    public static function wakeup($id)
    {
        if (Arr::hasKey(self::$pool, $id) && self::$pool[$id] === self::SLEEPING) {
            // Assume stored data is serialized
            self::$pool[$id] = self::retrieve($id);
            Dev::do(null, [self::$pool[$id]]);
            self::$audit[$id]['used'] = true;
        }
    }

    public static function sleep($id)
    {
        if (Arr::hasKey(self::$pool, $id) && self::$pool[$id] !== self::SLEEPING) {
            // Without a backing store, replacing the pool entry would discard
            // the only copy and wakeup() could never recover it.
            if (!self::$storage) {
                return;
            }

            Dev::do(null, [self::$pool[$id]]);
            self::store($id, self::$pool[$id]);
            self::$pool[$id] = self::SLEEPING; // Mark the object as stored, not active in memory
            self::$audit[$id]['used'] = false;
        }
    }

    public static function sleepAll()
    {
        foreach (self::$pool as $id => $object) {
            if ($object !== self::SLEEPING) {
                self::sleep($id);
            }
        }
    }

    /*
     * Running-memory snapshots are deliberately separate from the legacy
     * object pool above. The pool retains its existing sleep/wakeup contract;
     * this registry is opt-in and inactive until up() is called.
     */
    protected static bool $memoryActive = false;
    protected static array $memory = [];
    protected static array $memoryConfig = [
        'max_entries' => null,
        'max_bytes' => null,
        'max_age' => null,
        'ttl' => null,
    ];
    protected static ?Storage $memoryStorage = null;
    protected static string $memoryStorageIdKey = 'memory_snapshot_id';

    public static function up(array $config = []): bool
    {
        self::configureMemory($config);
        self::$memoryActive = true;
        return true;
    }

    public static function down(bool $clear = false): bool
    {
        self::$memoryActive = false;
        if ($clear) self::clearMemory();
        return true;
    }

    public static function active(): bool
    {
        return self::$memoryActive;
    }

    /**
     * Configure optional running-memory limits. Null means unbounded.
     * Supported limits: max_entries, max_bytes, max_age, and ttl.
     */
    public static function configureMemory(array $config): void
    {
        $allowed = array_keys(self::$memoryConfig);
        foreach ($config as $key => $value) {
            if (!in_array($key, $allowed, true)) {
                throw new \InvalidArgumentException("Unknown memory policy '{$key}'.");
            }
            if ($value !== null && (!is_int($value) || $value < 0)) {
                throw new \InvalidArgumentException("Memory policy '{$key}' must be a non-negative integer or null.");
            }
            self::$memoryConfig[$key] = $value;
        }
        if (self::$memoryActive) self::maintainMemory();
    }

    /**
     * Store an explicit portable projection. Arbitrary object graphs are never
     * retained or serialized implicitly; objects must expose memorySnapshot(),
     * snapshot(), JsonSerializable, toArray(), or Stringable.
     */
    public static function remember(string $key, mixed $value, array $metadata = []): bool
    {
        if (!self::$memoryActive) return false;
        if (trim($key) === '') throw new \InvalidArgumentException('A memory key must be non-empty.');

        $snapshot = self::projectMemoryValue($value, []);
        $now = microtime(true);
        $encoded = serialize($snapshot);
        self::$memory[$key] = [
            'value' => $snapshot,
            'created_at' => $now,
            'last_accessed' => $now,
            'bytes' => strlen($encoded),
            'priority' => (int) ($metadata['priority'] ?? 0),
            'depth' => (int) ($metadata['depth'] ?? 0),
            'metadata' => self::projectMemoryValue($metadata, []),
        ];
        self::maintainMemory();
        return array_key_exists($key, self::$memory);
    }

    public static function recall(string $key, mixed $default = null): mixed
    {
        if (!self::$memoryActive || !array_key_exists($key, self::$memory)) return $default;
        self::$memory[$key]['last_accessed'] = microtime(true);
        return self::$memory[$key]['value'];
    }

    public static function forget(string $key): bool
    {
        if (!array_key_exists($key, self::$memory)) return false;
        unset(self::$memory[$key]);
        return true;
    }

    /** Metadata-only inventory; snapshot payloads are not copied out. */
    public static function memoryEntries(): array
    {
        $entries = [];
        foreach (self::$memory as $key => $entry) {
            $entries[$key] = [
                'created_at' => $entry['created_at'],
                'last_accessed' => $entry['last_accessed'],
                'bytes' => $entry['bytes'],
                'priority' => $entry['priority'],
                'depth' => $entry['depth'],
                'metadata' => $entry['metadata'],
            ];
        }
        return $entries;
    }

    public static function memoryCount(): int
    {
        return count(self::$memory);
    }

    public static function memoryBytes(): int
    {
        return array_sum(array_column(self::$memory, 'bytes'));
    }

    public static function clearMemory(): void
    {
        self::$memory = [];
    }

    /** Apply configured age, TTL, entry-count, and byte-budget policies. */
    public static function maintainMemory(?float $now = null): void
    {
        if (!self::$memoryActive || self::$memory === []) return;
        $now ??= microtime(true);
        $maxAge = self::$memoryConfig['max_age'];
        $ttl = self::$memoryConfig['ttl'];

        foreach (self::$memory as $key => $entry) {
            $ageExpired = $maxAge !== null && $maxAge > 0 && ($now - $entry['created_at']) > $maxAge;
            $ttlExpired = $ttl !== null && $ttl > 0 && ($now - $entry['last_accessed']) > $ttl;
            if ($ageExpired || $ttlExpired) unset(self::$memory[$key]);
        }

        $maxEntries = self::$memoryConfig['max_entries'];
        $maxBytes = self::$memoryConfig['max_bytes'];
        while (self::$memory !== [] &&
            (($maxEntries !== null && $maxEntries > 0 && count(self::$memory) > $maxEntries) ||
             ($maxBytes !== null && $maxBytes > 0 && self::memoryBytes() > $maxBytes))) {
            $keys = array_keys(self::$memory);
            usort($keys, static function ($left, $right): int {
                $a = self::$memory[$left];
                $b = self::$memory[$right];
                return ($a['priority'] <=> $b['priority'])
                    ?: ($b['depth'] <=> $a['depth'])
                    ?: ($a['last_accessed'] <=> $b['last_accessed'])
                    ?: ($a['created_at'] <=> $b['created_at']);
            });
            unset(self::$memory[$keys[0]]);
        }
    }

    /** Set or retrieve the explicit Storage adapter used for snapshot persistence. */
    public static function memoryStorage(?Storage $storage = null): ?Storage
    {
        if (func_num_args() === 0) return self::$memoryStorage;
        self::$memoryStorage = $storage;
        return self::$memoryStorage;
    }

    /** Restore a retained snapshot into an explicitly compatible participant. */
    public static function restoreInto(string $key, MemorySerializable $participant): bool
    {
        $snapshot = self::recall($key);
        if (!is_array($snapshot)) return false;
        $participant->restoreMemorySnapshot($snapshot);
        return true;
    }

    /** Persist one retained snapshot only when explicitly requested. */
    public static function persistMemory(string $key): bool
    {
        if (!self::$memoryStorage || !array_key_exists($key, self::$memory)) return false;
        $storage = self::$memoryStorage;
        $storage->clear();
        $storage->{self::$memoryStorageIdKey} = $key;
        $storage->data = serialize(self::$memory[$key]);
        $storage->status(self::WRITE_PENDING);
        $storage->write();
        if ($storage->status() !== Storage::STATUS_SUCCESS) {
            throw new \RuntimeException('Memory snapshot could not be persisted.');
        }
        return true;
    }

    /** Restore one explicitly persisted snapshot without deleting its backing record. */
    public static function restoreMemory(string $key): bool
    {
        if (!self::$memoryActive || !self::$memoryStorage) return false;
        $storage = self::$memoryStorage;
        $storage->{self::$memoryStorageIdKey} = $key;
        $data = $storage->read()->data;
        if (!is_string($data) || $data === '') return false;
        $entry = @unserialize($data, ['allowed_classes' => false]);
        if (!is_array($entry) || !array_key_exists('value', $entry)) return false;
        self::$memory[$key] = $entry;
        self::maintainMemory();
        return array_key_exists($key, self::$memory);
    }

    private static function projectMemoryValue(mixed $value, array $seen): mixed
    {
        if (is_scalar($value) || $value === null) return $value;
        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) $result[$key] = self::projectMemoryValue($item, $seen);
            return $result;
        }
        if ($value instanceof \DateTimeInterface) return $value->format(DATE_ATOM);
        if ($value instanceof \BackedEnum) return self::projectMemoryValue($value->value, $seen);
        if (is_resource($value)) {
            return ['@type' => 'resource', '@resource_type' => get_resource_type($value)];
        }
        if (is_object($value)) {
            $id = spl_object_id($value);
            if (isset($seen[$id])) return ['@type' => get_class($value), '@ref' => $id];
            $seen[$id] = true;
            if (method_exists($value, 'memorySnapshot')) {
                return self::projectMemoryValue($value->memorySnapshot(), $seen);
            }
            if ($value instanceof \JsonSerializable) {
                return self::projectMemoryValue($value->jsonSerialize(), $seen);
            }
            if (method_exists($value, 'snapshot')) {
                return self::projectMemoryValue($value->snapshot(), $seen);
            }
            if (method_exists($value, 'toArray')) {
                return self::projectMemoryValue($value->toArray(), $seen);
            }
            if ($value instanceof \Stringable) return (string) $value;
            return ['@type' => get_class($value), '@object_id' => $id];
        }
        return $value;
    }

}
