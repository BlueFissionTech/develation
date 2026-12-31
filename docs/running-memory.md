# Running Memory

## Purpose

Running memory is an optional, process-local snapshot registry for retaining selected state across a long-running execution. It is distinct from the legacy `Mem` object pool, which continues to manage live objects through `register()`, `sleep()`, and `wakeup()`.

The running-memory registry is inactive by default. While inactive, `remember()` returns `false` and does not project or retain the supplied value. It has no default expiry, age limit, entry limit, or byte limit.

## Activation and lifecycle

- `Mem::up($config = [])` activates the registry and optionally applies retention limits.
- `Mem::down()` deactivates it but preserves existing snapshots.
- `Mem::down(true)` deactivates and clears snapshots.
- `Mem::active()` reports activation state.
- `Mem::clearMemory()` clears snapshots without changing activation.

The existing object-pool API and its threshold are intentionally independent of these controls. Activating running memory does not change pool registration, sleeping, wakeup, or flush behavior.

## Explicit projections

Call `Mem::remember($key, $value, $metadata = [])` only at a boundary where the retained information is known and useful. The registry stores a portable projection, not a live object graph.

Supported projections include scalar and array data, dates, backed enums, and objects exposing `memorySnapshot()`, `JsonSerializable`, `snapshot()`, `toArray()`, or `Stringable`. Unsupported objects become descriptive type/identity references rather than being reflectively serialized.

For stateful classes that need a deliberate export/import boundary, implement `MemorySerializable` and use `SmartSerializable`. The class must define `exportMemoryState()` and `importMemoryState()`; these methods select the fields that may be retained and restored. The trait does not guess at private object state.

- `Mem::recall($key, $default = null)` reads a retained projection and refreshes its access time.
- `Mem::forget($key)` removes one projection.
- `Mem::memoryEntries()` returns metadata only.
- `Mem::restoreInto($key, $participant)` applies a retained projection to a compatible `MemorySerializable` participant.

Trace records, behavioral history, and context are not persisted or registered automatically. A host or downstream integration must choose the exact projection—for example, `$host->traceExport()` or an explicitly selected context export—and provide its own key and metadata. This keeps retention separate from the semantic lifetime of the underlying behavior or context.

## Retention policy

All limits are optional and default to `null` (unbounded). `Mem::up()` or `Mem::configureMemory()` accepts:

| Policy | Meaning |
| --- | --- |
| `max_entries` | Maximum number of snapshots retained |
| `max_bytes` | Approximate serialized size budget |
| `max_age` | Maximum age from snapshot creation, in seconds |
| `ttl` | Maximum idle time since last access, in seconds |

When an entry or byte budget is exceeded, eviction prefers lower priority, then greater depth, then least recently accessed, then oldest creation time. Priority and depth are metadata supplied by the caller; the fixture does not infer their semantic meaning.

`Mem::maintainMemory()` applies configured policies. It is also called after remembering a value and after changing policy while active. A zero or null limit is treated as unbounded.

## Persistence

Persistence is explicit, never automatic. Supply an existing `Storage` adapter with `Mem::memoryStorage($storage)`, then call `Mem::persistMemory($key)` or `Mem::restoreMemory($key)` deliberately. Persisted content is the portable snapshot envelope, not the original object. Applications remain responsible for choosing storage scope, security, and cleanup.

## Initial use and boundaries

Useful initial projections include selected `Behaves` history, explicitly open `Context` values, `Traceable::traceExport()` output, and downstream conversation or interaction state. These should remain explicit call-site decisions until stable participant-specific projections are justified.

The fixture does not:
- infer that an idle object is disposable;
- impose a default TTL or purge schedule;
- persist every trace or behavior automatically;
- treat snapshot eviction as expiration of the underlying semantic object;
- serialize arbitrary private object graphs;
- establish implicit context or trace-parent propagation.

The registry is process-local. Applications needing durable or shared memory must explicitly connect an appropriate `Storage` adapter or downstream service.
