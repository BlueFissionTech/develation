# Request and behavioral lifecycle tracing

Traceable is an optional lifecycle evidence capability for existing objects.
It does not introduce a replacement application, service, system, machine,
process, client, or connection abstraction. It composes with the library's
existing architecture and preserves the distinction between behavioral
execution and recorded evidence.

## Lifecycle model

A request or command creates a trace span at the boundary that receives it.
The span remains open while the boundary performs its work and delegates to
other objects. It is completed when the boundary returns a response, observes
a process exit, or records a failure.

A span contains:

- An operation stamp and timestamp.
- A request Statement or a compact request descriptor.
- Ordered Statements describing selected actions, state transitions, and
  dispatcher notifications observed while the span is active.
- A response Statement or completion descriptor.
- Outcome metadata, completion time, duration, and optional exception details.
- An optional parent stamp linking the span to the enclosing lifecycle.

Trace order is evidence of recorded sequence, not proof of causation. A
successful local dispatch is not proof that a remote system accepted a
message. Consumers still own their domain's meaning of success, failure,
delivery, and verification.

## Traceable API

- `recordTrace($operation, $entries, $metadata)` adds a completed or
  manually assembled Record.
- `beginTrace($operation, $request, $metadata)` begins a lifecycle span and
  returns its Record.
- `completeTrace($record, $response, $metadata, $failure)` closes that span.
  Asynchronous operations should complete at their actual terminal boundary,
  not when the start method returns.
- `traceActive()` returns the most recently begun, still-open span.
- `traceParent($record)` sets or retrieves the parent Record used to correlate
  a child object's next span.
- `traceChild($object)` registers a traceable child for recursive aggregation
  and associates it with the host's current/latest Record.
- `traceAggregate([], true)` returns a nested host tree. The default
  `traceAggregate()` returns a chronological flat list across the host and
  its registered descendants. `traceRequestAggregate($root, true)` filters
  that graph to descendants whose parent-stamp chain belongs to one root
  request; its default form returns the same request as a chronological list.
- `trace()`, `traces()`, `traceCount()`, and `traceExport()` retain their
  existing ledger selection and export semantics.

Trace parentage is explicit. There is no process-global trace state, implicit
ambient context, or dependency on a logging backend. A consumer can propagate
a parent Record into any child that composes Traceable.

## Existing architecture integration

### Application and Service

`Services\Application` begins an application request span in `process()`
and completes it in `run()`. This spans gateway processing, request
preparation, service dispatch, and the final application outcome.

`Services\Service` records `message()` and `call()` lifecycles. Registered
service wrappers and their instantiated service objects can be included as
children. A service instance's nested calls inherit the service span as their
parent when it is traceable.

### System, Machine, and Process

`System\System` records synchronous command execution and asynchronous
process-start requests. `System\Process` records process start and remains
open until exit is observed, stopped, or closed. A System trace links to its
Process child. Synchronous command execution waits on the Process' actual
running status before collecting output and closing the process resource.

`System\Machine` composes Traceable and registers its internal System
object as a child. Its telemetry getters create measurement spans; delegated
system commands become nested Process spans. Consumers can add domain-specific
machine changes or observations at the same boundary.

### Connections and database adapters

The base `Connections\Connection` composes Traceable and records open and
close spans. Query spans are implemented by:

- `Connections\Curl`: method, target host, payload type, HTTP status, result
  type, and connection status.
- `Connections\Database\MySQLLink`: driver, query input type, configured
  table, result type, and connection status.
- `Connections\Database\SQLiteLink`: the same descriptor plus binding
  count; binding values are not copied.
- `Connections\Database\MongoLink`: driver, input type, collection, result
  type, and connection status.

These adapters deliberately avoid copying raw request bodies, credentials,
query bindings, or result payloads into the trace by default. Engineers can
add domain-specific Statements at a higher layer when they have an explicit
reason and suitable data-handling policy. The low-level trace records the
transport or database operation boundary without becoming a general-purpose
packet capture or query logger.

The `Data\Storage\MySQL`, `Data\Storage\SQLite`, and
`Data\Storage\Mongo` storage adapters also create activation, read, write,
and delete spans. Each registers its underlying Link as a traceable child and
passes the active storage Record into the Link before database work. This
produces a storage-operation → connection/query hierarchy when the storage
object is itself registered under an application service.

The connection adapters are traceable independently. When a connection is
owned by another traceable object, that owner can register it with
`traceChild()` and set its parent Record to obtain a nested aggregate.

## Hierarchical and linear investigation

A typical HTTP request may produce a chain such as:

```text
Application request
└── Service message / call
    └── Client HTTP request
        └── Curl connection open
        ├── Curl query
        └── Curl connection close
```

A service may also create further services or traceable database/storage
adapters. Register each child with `traceChild()` at the point where the
owning object knows its relationship. The aggregate then provides either:

- A hierarchical view grouped by host, with each host's ordered Records.
- A linear view of all included Records sorted by their high-resolution
  start time.

The aggregate is intentionally bounded by the registered object graph. It
does not discover arbitrary objects, inspect unrelated global instances, or
claim to include work performed outside the propagated trace relationship.
This makes the result predictable and avoids accidental cross-request mixing.

## Instrumentation and lifecycle notifications

Dispatcher hosts that compose Traceable can call `observeTraceBehaviors()`
after dispatcher initialization. `Dispatches::trigger()` then forwards each
notification to the trace capability while a span is active. Compact
Statements retain the behavior name and selected lifecycle fields such as
stage, operation, action, and state-transition endpoints. Arbitrary event
payloads are not copied, and no observer handlers are registered, so trace
instrumentation does not alter behavior registration or capability checks.

This observer is opt-in and scoped to the host's active span. It does not
replace event dispatch, change handler ordering, or make a trace authoritative
over the host's actual state.

## Operational considerations

- **Concurrency:** parentage is explicit and records are object-local. For
  interleaved asynchronous work, retain the exact parent Record and pass it
  into the child instead of relying on the convenience `traceActive()`
  accessor. Automatic dispatcher-event capture assumes sequential dispatch
  within one host; overlapping spans on the same host need explicit per-span
  instrumentation to avoid ambiguous event ownership.
- **Retention:** the default ledger is in-memory and unbounded for the
  lifetime of its host. Consumers must define pruning, export, and persistence.
- **Privacy:** low-level adapters capture descriptors, not credentials or
  payload contents. Application-level Statements should follow the same
  principle.
- **Failure handling:** thrown exceptions are recorded and rethrown. Trace metadata
  stores the exception class and a message hash/length, not the raw message.
  A failure status returned without an exception is retained as outcome
  metadata by the adapter.
- **Causality:** timestamps and parentage describe sequence and containment,
  not causal proof. Causal claims require domain evidence.

## Relationship to existing prototype tracing

`Behavioral\Record` composes the Prototype `Trace` trait. Its ordered
entries can be represented as Statements, while `Traceable` owns the
Collection ledger. This is separate from `Behaves` internal history and
`Proto::history()`. Those histories retain their existing responsibilities.

The thermostat example remains a small demonstration of feedback evidence:

```sh
php examples/cybernetics/thermostat.php
```
