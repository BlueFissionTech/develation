# Request and behavioral lifecycle tracing

Traceable is an optional lifecycle evidence capability for existing objects.
Recording is **disabled by default**, even when the trait is composed into a
host. Composition supplies the capability; it does not activate the recorder.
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

## Semantic Statements

Trace entries use the canonical `Prototypes\\Statement` structure:

```php
new Statement([
    'source' => $service,                 // object that generated the statement
    'type' => Statement::DECLARATION,     // DECLARATION, DIRECTIVE, or QUERY
    'primary' => Classification::SELF,   // grammatical perspective anchor
    'predicate' => Predicate::CAPTURED,
    'focus' => Classification::TRACE,    // what the predicate is about
    'relator' => Relator::IN,
    'referent' => $requestDescriptor,    // value/object/another Statement
    'modality' => Modality::ASSERTION,
    'target' => $intendedConsumer,        // optional; not a delivery instruction
    'condition' => null,
    'context' => [],
    'position' => null,
    'negated' => false,
    'classification' => null,             // optional classification metadata
]);
```

The three statement kinds are static constants on `Statement`: `DECLARATION`,
`DIRECTIVE`, and `QUERY`. They describe communicative form, not transport.
A directive with a target may describe a stored process or datum without ever
being sent. `source` identifies the generating object; `target` identifies
an intended consumer when one is known. Neither field requires a messaging
protocol. `primary`, `focus`, and `referent` are grammatical roles;
`predicate`, `relator`, and `modality` use the existing semantic token
vocabularies. Classification is optional.

Statements can contain other Statements at any value position. Serialization
walks nested arrays and Statements recursively. Objects that expose
`JsonSerializable`, `snapshot()`, or `toArray()` serialize through those
contracts; dates, backed enums, and stringable values are normalized, while
opaque objects become reference descriptors rather than having
their arbitrary properties exposed. A handle is preferred when the object
exposes `handle()`; otherwise the descriptor carries a process-local object
identifier. These descriptors are descriptive, not automatic rehydration.

Traceable assigns `source` to the host that creates the trace evidence. When a
child records its relationship into a known parent Record, that owning parent
is assigned as `target`; otherwise the target remains unspecified. Callers may
set a different intended consumer explicitly. Low-level trace statements use
`Classification`,
`Predicate`, `Relator`, and `Modality` constants rather than introducing
trace-specific vocabulary.

## Scoped context

Traceable hosts compose the generic `Prototypes\\Context` capability. Context
values are closed by default and remain local to their owning object. Scope
relationships are not inferred: the owner or downstream consumer chooses scope
names, field scopes, and explicit propagation boundaries. `traceChild()` is an
explicit registration/correlation operation, not automatic discovery of an
object graph.
The default scope identity is the concrete host class; a host can refine it
with `contextScope()` (for example, a process, domain, region, or zone), override an
individual field's origin with `contextFieldScope()`, and selectively open
fields for upward or downward propagation:

```php
$application->contextScope('application:checkout');
$application->contextValue('request-id', $requestId);
$application->contextVisibility('request-id', 'open', 'down');
$service->contextImport($application->contextExport('down'), true);

$service->contextValue('result-count', 3);
$service->contextVisibility('result-count', 'open', 'up');
$application->contextImport($service->contextExport('up'));
```

Context propagation is deliberately separate from trace registration. A host
or downstream consumer explicitly calls `contextExport('down')` and
`contextImport()` to share selected fields with a child, and explicitly imports
`contextExport('up')` when upward sharing is intended. Imported values remain
inherited, so a child's own local value shadows an inherited value with the
same key. Re-import with the replacement flag at a new request boundary to
prevent stale inherited values from lingering. This is a boundary-sharing
mechanism, not a global context registry; unrelated objects and sibling
branches do not see closed fields. `traceChild()` only registers a child for
trace correlation when tracing is enabled; it does not propagate context.

## Traceable API

Enable recording deliberately at the boundary or for the diagnostic window:

```php
$application->enableTrace();
$request = $application->beginTrace('application.request', $safeRequestDescriptor);
try {
    // Handle the request and delegate to explicitly registered trace children.
    $application->completeTrace($request, $safeResponseDescriptor);
} finally {
    // Optional: stop capturing future operations while retaining this evidence.
    $application->disableTrace();
}
```

`traceEnabled()` reads the current setting; `traceEnabled(true)` also sets it.
`enableTrace()` and `disableTrace()` are explicit convenience methods. A
recording-disabled host does not allocate a ledger, create spans, or capture
dispatcher behavior. Disabling clears active-span bookkeeping but preserves
already retained records for inspection. `traceClear()` releases the host's
retained ledger and active-span bookkeeping.

Trace records are held **in memory on the host that recorded them**. Traceable
does not write records to Storage, a database, or another Traceable destination.
This avoids hidden persistence policy and recursive self-observation. A
long-running host that leaves tracing enabled must manage retention explicitly
or disable and clear its ledger; an optional bounded/TTL-aware memory fixture
can be introduced separately without coupling Traceable to storage.

- `recordTrace($operation, $entries, $metadata)` adds a completed or
  manually assembled Record when enabled; it returns `null` while disabled.
- `beginTrace($operation, $request, $metadata)` begins a lifecycle span and
  returns its Record when enabled, or `null` while disabled.
- `completeTrace($record, $response, $metadata, $failure)` closes that span; a
  null record is safely ignored.
  Asynchronous operations should complete at their actual terminal boundary,
  not when the start method returns.
- `traceActive()` returns the most recently begun, still-open span.
- `traceParent($record)` sets or retrieves the parent Record used to correlate
  a child object's next span.
- `traceChild($object)` registers a traceable child for recursive aggregation
  and associates it with the host's current/latest Record. Registration is
  ignored while tracing is disabled and does not share context.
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

A typical request can combine transport and persistence work:

```text
Application request
└── Service call
    ├── Client HTTP request
    │   └── Curl query
    └── Storage operation
        └── Database Link query
            └── Connection lifecycle
```

The exact tree follows the registered ownership graph. A Storage adapter
registers its underlying Link; a Service registers its Storage or Client
instances; Application registers its Service objects. This yields an
Application → Service → Storage → Connection trace when those are the actual
delegation relationships. A service may also have parallel Client and Storage
children; the trace does not invent a parent-child edge based on class names.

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
