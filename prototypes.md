# Prototypes Substrate

DevElation's `src/Prototypes/` surface is a generic substrate for world-modeling,
stateful entities, conditions, collectives, and causal context. It is not a
reasoning engine. It exists so other Blue Fission libraries can share one set
of signatures, metadata contracts, hooks, and event surfaces.

## Design Intent

- Keep the substrate generic and useful on its own.
- Prefer traits and lightweight interfaces over inheritance-heavy design.
- Reuse DevElation patterns:
  - `Obj` field storage
  - `Arr`, `Str`, `Val` normalization
  - `DevElation::apply` and `DevElation::do`
  - optional behavior dispatch when the carrier already supports it
- Do not embed Automata-specific graph or simulation logic in this library.
- Do not lead with new JenSS grammar. Runtime-backed adapters should come first.

## Core Surface

### Traits

- `Proto` (composes the generic `Context` value collection)
- `Blueprint`
- `Artifact`
- `Entity`
- `Agent`
- `Position`
- `Domain`
- `Collective`
- `HasConditions`
- `Signal`
- `Context`
- `IsCausal`
- `HasCollectives`

### Interfaces

- `Contracts\\Conditional`
- `Contracts\\Causal`
- `Contracts\\DomainAware`
- `Contracts\\CollectiveAware`

## Semantic Stack

- `Proto`: anything knowable, measurable, labelable, relatable, and inspectable.
- `Blueprint`: a semantic pattern or template for a kind of thing.
- `Artifact`: a blueprint-realized thing with substance or thingness.
- `Entity`: a reactionary artifact that can respond to conditions, state, and events.
- `Agent`: an entity with autonomy or external control.
- `Domain`: a world/context model for members, collectives, rules, and subdomains.
- `Collective`: a shared-fate grouping inside a domain such as a flock, fleet, crowd, or cloud.
- `Position`: orthogonal multi-dimensional location or frame context.

## Normalized Metadata

Prototype-bearing carriers should be able to expose, directly or through
`snapshot()`, these common fields:

- `id`
- `kind`
- `name`
- `labels`
- `traits`
- `state`
- `properties`
- `measures`
- `relations`
- `conditions`
- `causes`
- `effects`
- `integrity`
- `history`
- `summary`
- `domain`
- `position`
- `collectives`

Additional metadata may be present for blueprint, artifact, agent, domain, and
collective-specific concerns.

## Conditions

Condition `confidence` defaults to `0.0` for callable, array, and shorthand records. It is optional bounded metadata in the range 0–1 for downstream resolution policy; it is not a measure of predicate truth. `conditionsMet()` evaluates the registered predicate and does not apply a confidence threshold. Non-finite or out-of-range confidence is rejected. Prototype `integrity` is a separate intrinsic condition measure and is `null` until assessed.


`HasConditions` is intentionally simple. It is meant to support:

- action guards
- state prerequisites
- migration dependencies
- domain constraints
- game rules
- simulation defaults
- causal candidate filtering

Condition records may be:

- callables
- plain arrays
- simple named references

The default implementation understands:

- `path`
- `expected`
- `operator`
- `resolver`
- `confidence`

Supported operators include:

- `requires` (default truthiness requirement)
- `equals` / `eq` / `is`
- `strict` / `===`
- `not_equals` / `neq` / `is_not`
- `gt`
- `gte`
- `lt`
- `lte`
- `in`
- `not_in`
- `truthy`
- `falsy`

Unknown operators raise `InvalidArgumentException`; they are never silently
interpreted as truthiness. Dotted paths resolve against the supplied runtime
context first, then prototype properties, then prototype state. A present key
whose value is `null` is distinct from a missing key and takes precedence over
fallback sources. Explicit `expected: null` is also preserved.

## Causality

`IsCausal` stores and filters candidate causes/effects. It does not perform
advanced inference by itself. Its purpose is to create a stable structure for:

- causal records
- candidate prior conditions
- effect chains
- hooks for future graph reasoning
- simulation and state-engine integration

Automata can later consume these records through graph edges, decision scoring,
or simulation loops.

## Domain And Collective Registry

The preferred grouping mechanism is a domain-level registry, not value tags.

- `Domain` owns members, subdomains, rules, defaults, state, and collectives.
- `Collective` represents shared membership and shared destiny.
- `HasCollectives` lets any prototype-bearing object join or leave named
  collectives without depending on a specific simulation or graph engine.

Examples:

- sheep -> flock
- trucks -> fleet
- people -> crowd or mob
- droplets -> cloud
- bulls -> herd or stampede

Collectives may carry:

- members
- shared rules
- shared state
- shared destiny
- shared position or anchor
- shared conditions
- shared causal hints

## Forward Compatibility

### Automata

This substrate is intentionally compatible with future adaptation in:

- `Goal`
- `Simulation`
- `GameTheory`
- `Comprehension`
- `DecisionTree`
- `Memory`
- graph/path reasoning

Expected integration approach:

- Automata consumes normalized snapshots and relation/condition/causal records.
- Automata keeps all real scoring, search, pathing, and simulation logic.
- Automata may wrap or extend Develation substrate traits in richer classes.

### Jenss Interpreter

This substrate is intentionally compatible with runtime adapters and modules
such as:

- `intelligence.agent`
- `intelligence.entity`
- `intelligence.artifact`
- `intelligence.domain`
- `intelligence.collective`
- `intelligence.blueprint`
- `intelligence.position`

Expected integration approach:

- start with runtime factories/adapters
- preserve `make(...)`, `snapshot()`, and `explain()`
- avoid grammar-first expansion until the substrate proves stable

## Existing Develation Enhancement Opportunities

These traits should remain connected to the rest of the library:

- `Behavioral\\StateMachine`
  - state guards and transitions can reuse `HasConditions`
  - event/state histories can reuse `IsCausal`
- `Data\\Graph`
  - prototype/domain/collective relationships can project naturally into nodes and edges
- `Data\\Schema`
  - conditions and defaults can inform schema constraints and pre-validation
- `Data\\Storage`
  - prototype snapshots serialize cleanly for persistence and migration planning
- `Services`
  - domain defaults and shared rules can help scope applications/services

## Current Scope

This first substrate pass focuses on:

- stable trait and interface signatures
- normalized metadata
- hooks and optional behavior dispatch
- domain/collective registries
- condition and causal records

It deliberately does not attempt:

- theorem proving
- full causal inference
- graph search
- game simulation
- Automata-specific reasoning


## Foundational contracts and interoperability

The expanded foundation now includes semantic vocabulary, statements and resolutions,
identity and access records, dimensional references, optional topology, descriptive
carriers, and programmatic macros. These additions remain composable and descriptive;
they do not introduce a universal ontology, graph engine, evaluator, scheduler, or
execution model.

See [Foundational Architecture](foundational-architecture.md) for the contract
catalog, semantic distinctions, compatibility notes, and intended integration
directions for System, Services, and Behavioral components. That document
distinguishes the current library surface from future work so downstream
integrations can build on these contracts without assuming that planned
integrations already exist.

## Informative Prototype Forms

The concrete environmental routine forms are `Phase`, `Pulse`, and `Activity`.

- `Signal` is an informative value-bearing capability. Its payload may be any
  PHP value, including domain objects and statements. Live access preserves
  type and object identity; `signalSnapshot()` is the explicit portable boundary.
- `Pulse` is an immediate, stateless `Behavior` prototype that composes
  `Signal` and `HasRoutines`. It does not imply a scheduler, delivery system,
  or spatial event.
- `Phase` is a state-bound `Behavior` prototype that composes
  `HasRoutines` and the generic `Context` value collection.
- `Activity` is an action-oriented `Behavior` prototype that composes
  `HasRoutines` and `Exchange`.

These are sibling prototype forms. They do not replace internal
`Behavior` / `State` / `Event` / `Action` semantics.

## Context, Statements, And Resolution

`Context` is a named key/value collection with no restrictions on value type
or interpretation. It can hold state, references, statements, signals, or
domain-specific material. A phase may carry ambient context; an exchange may
refer to that same context when a communication operation needs it.

Context values remain live and retain their original types. `contextSnapshot()`
is a portable representation boundary: nested arrays are normalized
recursively; Develation value objects, dates, backed enums, JSON-serializable
objects, objects exposing `snapshot()` or `toArray()`, and stringable objects
are converted to values. Unsupported objects and resources raise
`InvalidArgumentException` rather than leaking live handles into a purported
snapshot. Snapshot conversion does not promise deep cloning of arbitrary
external state. The composite `phaseSnapshot()` and `pulseSnapshot()` methods
are descriptive views rather than portable exports: they preserve live Context
and Signal values, including opaque object identity. Call `contextSnapshot()`
or `signalSnapshot()` explicitly when a portable representation is required.

`Statement` is the shared semantic communication structure for claims,
expectations, observations, and evidence. `Resolution` may express a
resolved, unresolved, or indeterminate result with optional confidence,
evidence, uncertainty, reasons, and provenance. These structures do not
require every operation or object to complete an evidence lifecycle.

A `Resolution` captures portable snapshots of its value, alternatives,
uncertainty, reasons, evidence, and provenance at construction. Its accessors
and later snapshots do not expose mutable object references supplied by the
caller. Values must be scalar, array-based, or convertible through the
supported snapshot conventions; unsupported objects and resources are
rejected.

An operation may execute, be acknowledged, produce an observed result, and
then be resolved against its expectations. Each is a distinct stage. Missing
observation is not evidence of absence; `void` should denote confirmed
absence, not unknown or inaccessible state.


## Operations And Evidence Lifecycle

`Macro` is a declarative composition. `Macro::crud()` provides a small
starting vocabulary for create, read, update, and delete intent; it does not
perform I/O or claim that a postcondition was achieved.

`Operation` executes a Macro through a consumer-supplied executor. The
executor is optional at construction time and may be assigned later; attempting
to execute without one raises a configuration error rather than pretending the
operation ran.

The optional `Contracts\\Executor` interface defines the object-executor
convention as `execute(Macro, arguments, context)`. It deliberately does not
receive an Operation instance, keeping contract implementations independent of
the coordinator. It is not mandatory: Operation also accepts PHP callables,
including closures, callable arrays, invokable objects, and `BlueFission\\Func`.
Callable executors receive `(Macro, arguments, context, Operation)`; objects
implementing the contract receive its three declared arguments. The optional
observer is a separate callable with signature
`(result, arguments, context, Operation)`; no universal Observer interface is
imposed.

The lifecycle has distinct execution, observation, and resolution stages.
The diagram shows the normal path and the independently retryable post-execution
stages.

```mermaid
flowchart TD
    A["Operation::execute()"] --> B{"Executor configured?"}
    B -->|No| C["LogicException; no run"]
    B -->|Yes| D["Qualify conditions"]
    D -->|Exception| E["FAILED: qualification.failed"]
    D -->|Unmet| F["BLOCKED; executor not called"]
    D -->|Satisfied| G["RUNNING"]
    G -->|Throws| H["FAILED: execution.failed"]
    G -->|Returns| I["EXECUTED"]
    I --> J{"Observer configured?"}
    J -->|Yes| K["Observe"]
    J -->|No| M{"Resolver configured?"}
    K -->|Throws| N["observation.failed"]
    K -->|Returns Statements| M
    M -->|Yes| O["Resolve"]
    M -->|No| P["Return execution result"]
    O -->|Throws| Q["resolution.failed"]
    O -->|Returns Resolution| P
    N --> R["observe(): retry observation only"]
    Q --> S["resolve(): retry resolution only"]
```


1. Configuration is checked before a run begins. Missing executor raises
   `LogicException` and does not increment the run count or create a trace.
2. Conditions qualify the effective run arguments and ambient context. An
   unmet condition produces `blocked`; the executor is not invoked. An exception
   during qualification is recorded as `qualification.failed` and marks the run
   `failed`.
3. The executor runs. A thrown exception is recorded as `execution.failed`; a
   returned value, including `null` or `false`, marks execution `executed`.
4. An optional observer may append explicit `Statement` evidence. Observer
   failure is recorded separately and does not rewrite successful execution.
5. An optional resolver evaluates the retained expectations and observations.
   Its resolution status is independent of Operation's execution status.

The Operation status describes execution, not evidence quality:
`ready`, `blocked`, `running`, `executed`, or `failed`. A resolver may
return resolved, contradictory, insufficient, or indeterminate without
changing `executed` to `failed`. Exceptions in observation and resolution
are rethrown to the caller and recorded as `observation.failed` or
`resolution.failed`, respectively.

After an observer or resolver failure, the corresponding stage can be retried
with `observe()` or `resolve()` without invoking the executor again. These
methods require a successfully executed operation and a configured callback.
Repeated observation appends new Statements; resolution uses the evidence
currently retained by the Operation. A retry clears a previous failure only when the same failed stage succeeds;
success in a different stage does not erase an unresolved failure.

Each call to `execute()` begins a new run and replaces the latest run's
arguments, context, result, observations, failure, and resolution. Expectations
remain attached to the Operation. The trace is cumulative across runs, and
`run_count` includes blocked attempts. Statements queued with
`addObservation()` are consumed by the next admitted run; a blocked attempt
does not consume them. Recursive execution and lifecycle reconfiguration from
inside an active callback are rejected.

Observers must return a `Statement`, an array containing only Statements, or
`null`. Invalid evidence is an observation-stage error rather than silently
discarded data. Execution can finish without an observer or resolver, and
neither stage is mandatory.


### Conditional operations

`Operation` composes `HasConditions` and implements the `Conditional`
contract. Conditions are qualification gates, not evidence statements and not
authorization policy by themselves. They are evaluated before the executor is
called, against a scope containing the effective run arguments, ambient
context, Macro, and Operation. Use `arguments.*` and `context.*` paths to
avoid confusing operation inputs with ambient facts.

```php
$operation = new Operation(
    Macro::crud('update', 'inventory/widget-17', [
        'data' => ['quantity' => 12],
    ]),
    $inventoryExecutor,
    $inventoryObserver,
    $inventoryResolver
);

$operation
    ->addCondition([
        'name' => 'quantity-supplied',
        'path' => 'arguments.data.quantity',
        'operator' => 'truthy',
    ])
    ->addCondition([
        'name' => 'operator-identified',
        'path' => 'context.actor',
        'operator' => 'truthy',
    ])
    ->addCondition([
        'name' => 'inventory-service-available',
        'resolver' => static fn (array $scope): bool =>
            ($scope['context']['inventory_available'] ?? false) === true,
    ]);

if (!$operation->canExecute(
    ['data' => ['quantity' => 12]],
    ['actor' => 'operator-42', 'inventory_available' => true]
)) {
    // Inspect unmet conditions or change the run inputs.
}

$result = $operation->execute(
    ['data' => ['quantity' => 12]],
    ['actor' => 'operator-42', 'inventory_available' => true]
);
```

The example uses illustrative collaborators; the executor, observer, and
resolver remain domain-supplied. `canExecute()` is a qualification preview,
not a reservation or guarantee: state may change between the preview and
execution, so `execute()` evaluates conditions again. Condition callbacks
receive the same scope array, the Operation, and the normalized condition
record. Condition confidence is metadata and does not alter the boolean
qualification result.

### Expectations, feedback, and cybernetic use

An expectation is a Statement describing a desired or anticipated condition.
It is not an instruction to the executor and does not prove that the condition
will occur. An observer returns Statements describing what it can actually
establish. A resolver evaluates the relationship between expectations and
observations and returns a Resolution with status, reasons, evidence, and
optional confidence.

```php
$operation->addExpectation(new Statement([
    'subject' => 'inventory/widget-17',
    'predicate' => 'has',
    'object' => ['quantity' => 12],
    'modality' => 'expectation',
]));

$result = $operation->execute($arguments, $context);
$resolution = $operation->resolution();

if ($resolution?->status() === ResolutionStatus::CONTRADICTORY) {
    // A policy or controller may decide how to respond.
}
```

This supports a cybernetic feedback pattern:

```mermaid
flowchart LR
    A["Desired condition / expectation"] --> B["Operation"]
    B --> C["Executor changes a domain"]
    C --> D["Observer gathers evidence"]
    D --> E["Resolver compares evidence"]
    E --> F["Feedback / Resolution"]
    F --> G["External policy or controller"]
    G -->|adjusts next inputs, context, or expectation| A
```

The loop is a composition pattern, not an autonomous feature of Operation.
Operation does not automatically modify expectations, retry failed domain
actions, tune parameters, or decide corrective behavior. A downstream
controller may use Resolution and its evidence to choose a subsequent
Operation, revise arguments, or establish a new expectation. This preserves
the distinction between execution, feedback, and control policy.

The feedback signal must also retain its epistemic limits. An executor return
is an execution acknowledgment; an observation is evidence gathered through a
particular access path; a resolution is an evaluation of that evidence against
expectations. An inaccessible or unobserved condition is not confirmed
absence. Confidence, when supplied by a resolver, qualifies its resolution
assessment and is not a universal probability or proof.

`Data\\Resolvers\\FileSystemResolver` is the first domain resolver. It
compares filesystem expectation Statements with explicit observation
Statements; it does not perform filesystem I/O itself. The operation's
observer must gather evidence appropriate to the filesystem and access
conditions. In particular, an inaccessible target must not be reported as
confirmed absence.


## Semantic Macros And Conditional Operations

`Macro` exposes the common Statement terms directly: `subject`, `predicate`, `relator`, `object`, `indirectObject`, and `modality`. Terms retain live PHP values and object identity. They describe the interaction; they do not prescribe how a domain executor performs it.

`parameters()` (also available as `arguments()`) holds declared/default values on the reusable Macro. `Operation::execute($arguments, $context)` accepts run-specific arguments separately from ambient context. Effective arguments are the Macro defaults overridden by that run's argument payload. The suggested `Contracts\\Executor` convention receives `(Macro, arguments, context)` and does not depend on the concrete Operation class. Any PHP callable is also accepted; callable executors receive `(Macro, arguments, context, Operation)`, while contract implementations receive the three-argument contract signature. Observers receive `(result, arguments, context, Operation)`. Run arguments are not written back into the Macro or carried into subsequent executions.

Operations compose `HasConditions` and expose the `Conditional` contract. Conditions are evaluated before the executor is invoked. Condition paths can address `arguments.*` and `context.*` independently. An unmet condition leaves the Operation in `BLOCKED` state, with unmet records available for inspection; it is not an execution exception.

`Data\\Executors\\FileSystemExecutor` is the first object-aware domain executor. It interprets CRUD Macro predicates and path subjects, supports string and path-object subjects, an optional indirect-object base directory, and can be configured with a root directory that constrains target resolution. Its `observe()` method is an optional observer callback; it inspects the resulting file state and returns a `Statement`. `FileSystemResolver` remains a separate evidence resolver. Neither observation nor resolution is mandatory for execution.


## Base-Library Boundaries

The prototype substrate is a vocabulary and set of composable capabilities,
not an application framework. The following boundaries are intentional:

- **Describe before prescribing.** Prototype records and traits expose meaning,
  state, relationships, and evidence without imposing one domain ontology.
- **Keep mechanisms separate.** Macro declares intent; Operation coordinates an
  execution; an executor performs domain work; an observer gathers evidence;
  a resolver evaluates evidence; a controller decides what to do next.
- **Keep composition optional.** Phase, Pulse, Activity, Context, Exchange,
  Statement, conditions, and routines remain independently useful.
- **Do not infer delivery from description.** Exchange describes payload,
  source, target, channel, delivery status, receipt, persistence, and TTL. It
  does not transport, queue, retry, or acknowledge a message by itself.
- **Do not infer control from feedback.** Expectations and resolutions can
  inform a controller, but the substrate does not automatically adapt, repeat,
  compensate, or optimize operations.
- **Preserve epistemic distinctions.** A successful executor return is not a
  verified postcondition. Unknown, inaccessible, and unobserved are not
  confirmed absence.
- **Do not prescribe runtime policy.** Scheduling, concurrency policy,
  persistence strategy, authorization, graph traversal, simulation, and
  domain-specific interpretation belong to the consumer that owns them.

Examples are executable composition experiments, not normative templates.
They demonstrate ways to combine the substrate; they do not establish mandatory
object models or imply that every application should use every prototype.
