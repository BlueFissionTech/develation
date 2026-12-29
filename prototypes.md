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

Condition `confidence` defaults to `0.0` for callable, array, and shorthand records. It is metadata for a downstream resolution policy, not a measure of predicate truth: `conditionsMet()` evaluates the registered predicate and does not apply a confidence threshold. Prototype `integrity` is a separate intrinsic condition measure and is `null` until assessed.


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

- `requires`
- `equals`
- `not_equals`
- `gt`
- `gte`
- `lt`
- `lte`
- `in`
- `not_in`
- `truthy`
- `falsy`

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

`Statement` is the shared semantic communication structure for claims,
expectations, observations, and evidence. `Resolution` may express a
resolved, unresolved, or indeterminate result with optional confidence,
evidence, uncertainty, reasons, and provenance. These structures do not
require every operation or object to complete an evidence lifecycle.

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

A small `Contracts\\Executor` interface provides a suggested object convention
with an `execute(Macro, arguments, context, Operation)` method. It is not a
requirement: Operation accepts any PHP callable, including invokable objects,
closures, callable arrays, and `BlueFission\\Func`. Objects implementing the
contract are dispatched through `execute()`; other callables are invoked
directly. This keeps the low-level boundary permissive while giving downstream
libraries a discoverable convention. The optional observer remains a callable
local to the operation, not a universal Observer interface. An existing
`Contracts\\Resolver` may then resolve the declared expectations against
explicit Statement observations.

The stages are intentionally independent:

1. Execution may complete successfully.
2. An observer may or may not produce evidence.
3. A resolver may or may not be supplied.
4. A supplied resolver may return resolved, contradictory, insufficient, or
   indeterminate.

A successful execution therefore remains successful even when no observation
or resolution exists. An insufficient resolution does not retroactively mean
that execution failed.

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
