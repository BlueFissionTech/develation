# Foundational Architecture: Contracts, Semantics, and Interoperability

This document records the intent behind the foundational prototype and semantic contracts introduced on the `architecture/foundations-phases-1-3` branch. It is both a reference for the current library surface and a boundary document for downstream integration work.

The goal is not to turn Develation into a universal runtime, ontology, graph engine, authorization engine, or application framework. The goal is to make independently useful parts of the library describe the same subjects and relationships in compatible ways.

## Design intent

The foundational layer should:

- Provide reusable vocabulary, data shapes, and composable capabilities.
- Preserve the distinction between a subject, its identity, its address, its classification, its state, and the evidence available about it.
- Allow the same subject to be referenced from multiple domains without forcing those domains to share one representation.
- Allow downstream systems to add their own execution, graph, policy, persistence, scheduling, and inference mechanisms.
- Keep descriptive records inspectable and serializable without implying that they are executable.
- Prefer explicit mappings and contextual relationships over accidental equivalence between identifiers.
- Avoid universal scoring formulas, mandatory inheritance trees, and consumer-specific coupling.

A trait records a capability or descriptive surface. A semantic token names a concept. A data record carries information. None of these automatically supplies a policy, evaluator, scheduler, interpreter, or runtime.

## Membership, domains, and collectives

`MemberAware` and `HasMembers` provide a small membership contract that does not require `Obj` or `Proto`.

```php
public function members(bool $recursive = false, bool $unique = true): array;
```

- A direct read preserves registry keys.
- Recursive traversal is opt-in and returns a flattened sequence of leaf members.
- Uniqueness is caller-controlled.
- Recursive traversal protects against cycles.
- Handle-like values are preferred for identity comparison; prototype IDs and ordinary IDs are class-scoped; otherwise object identity is used.
- Arbitrary values remain admissible. Values that cannot safely be compared by a stable identity are not assigned invented semantic identity.

`Domain` and `Collective` share the same live membership implementation. Their snapshot fields are projections of that registry, not competing sources of truth. `Domain::collectives()` and `HasCollectives::collectiveMemberships()` intentionally name different relationships.

A Domain is a context in which members, subdomains, rules, boundaries, and other structures may be related. A Collective describes a grouping or shared context within or across a domain. Neither requires a specific graph engine or a single global world model.

## Semantic vocabulary and statements

### Root classifications

`Semantics\Classification` provides a stable ordered set of root tokens:

`DOMAIN`, `NODE`, `PATH`, `HANDLE`, `BOUNDARY`, `ACCESS`, `EVENT`, `SIGNAL`, `STATE`, `TRACE`, `MOMENT`, `LINK`, `SHIFT`, `FLOW`, `VOID`, `MODEL`, `SELF`, `VALUE`, `RISK`, `LOAD`, `STRAIN`, and `RESOLVE`.

These are vocabulary anchors, not an exhaustive ontology or a set of required PHP classes. Consumers may extend them through their own taxonomy definitions without changing the root sequence.

VOID is a semantic meta-null: a name for absence or non-presence across contexts. It is not a trait or capability an instantiated object can acquire. Null, empty, unset, deleted, unavailable, and uninstantiated are related but distinct conditions. False and zero remain valid values unless a domain defines otherwise.

### Modality, predicate, and relator

- `Modality` describes the mode of a statement: assertion, requirement, permission, capability, propensity, specification, expectation, imperative, or operation.
- `Predicate` supplies verbal predicate vocabulary such as `is`, `has`, `expects`, `observed`, `supports`, and `causes`. It does not evaluate truth or compare values.
- `Relator` expresses relational orientation or structure such as containment, attachment, direction, association, or origin. It is not interchangeable with a predicate.

Negation qualifies a statement rather than requiring a compound predicate. For example, “unexpected in list” can be represented as predicate `expects`, relator `in`, object `list`, and `negated: true`.

### Statement and taxonomy

`Statement` is an extensible data contract. It preserves opaque downstream values and unknown fields. Its canonical fields include `subject`, `predicate`, `relator`, `object`, `indirect_object`, `modality`, `condition`, `context`, `position`, and `negated`. Earlier Automata field names are accepted at the construction boundary and normalized to canonical names.

`Taxonomy` is a prototype-backed registry of opaque definitions. It does not classify objects automatically, interpret definitions, or impose inheritance rules.

## Identity is not address, authentication, or access

The identity records are intentionally separate:

| Contract | Meaning |
|---|---|
| `Identifier` | A value assigned within an issuer or namespace. |
| `Handle` | An opaque address used to refer to a subject or resource. |
| `Identity` | A descriptive claim about a subject. |
| `Recognition` | A candidate match supported by evidence. |
| `Authentication` | A recorded authentication method and outcome. |
| `Trust` | A contextual assessment supported by evidence and reasons. |
| `AccessContext` | The actor, operation, resource, boundary, and contextual facts presented for evaluation. |
| `AccessDecision` | An inspectable contextual outcome. |
| `AccessEvaluator` | A policy-owned contract that evaluates an access context. |

A Handle can refer to an operator, agent, artifact, asset, database row, or compound resource. Its presence does not prove identity, ownership, reachability, authentication, trust, or permission. Optional scheme, namespace, and type metadata qualify the address and must not be discarded when comparing qualified handles.

A PID, user ID, session ID, command name, executable path, and application handle may all refer to one underlying subject from different domains. They are not interchangeable identifiers. Each is a projection issued for a particular purpose and scope; explicit mappings relate them.

Likewise, read access to an Application, read access to its files, and access to its running Process are distinct questions. Access must be evaluated against the relevant subject, operation, resource, boundary, and context. A single boolean attached to an entire application cannot express these distinctions.

Evidence is not proof. Recognition is not authentication. Authentication is not trust. Trust is not permission. An AccessDecision is not a credential or durable identity assertion. Implementations own policy and evidence interpretation; Develation does not prescribe a universal authorization algorithm.

## Basis, position, transformation, and topology

The dimensional contracts make reference systems explicit without choosing a universal geometry.

- `Basis` describes a reference system: dimensions, units, origin, orientation, and metadata.
- `Position` records coordinates interpreted relative to a Basis. Coordinates may be spatial, temporal, sequential, graph-relative, conceptual, or interface-relative.
- `Transformation` records a mapping between positions or bases.
- `Translation` records positional displacement, a narrower case than general transformation.
- `Continuum` describes an ordered or bounded extent.
- `Lattice` provides an optional relationship or interaction structure.
- `Region`, `Zone`, `Path`, and `Boundary` describe structural distinctions and traversal or containment context.

These records do not supply a universal coordinate algebra, graph traversal algorithm, or physical interpretation. Consumers define units, dimensional compatibility, transform composition, and topology appropriate to their domain.

The intended model permits a subject to have several coordinate representations. A process identifier may be a one- or two-dimensional projection (“shadow”) of a richer application/process context; a user identifier may be a projection of an operator's identity and behavioral context. Such projections are useful precisely because they are partial. They should be connected by explicit transformations and provenance, not treated as equivalent coordinates.

A Lattice may describe relationships between a System and a FileSystem, or between application-level and process-level structures. It is optional: a consumer may use a graph, table, mapping, or another representation instead.

## Descriptive carriers and history

The descriptive prototype traits are deliberately lightweight:

- `Signal`: an informative value-bearing capability; its payload may describe an object property, measurement, change, statement, or other domain value. It does not imply an event or delivery.
- `Trace`: an ordered record of observations or transitions.
- `Shift`: a change between conditions or positions.
- `Flow`: movement or transfer with optional endpoints, direction, and rate.
- `Model`: a descriptive model with inputs, outputs, assumptions, and limitations.
- `Moment`: a time or reference instant.
- `Value`: a quantity with optional unit and uncertainty.
- `Risk`: exposure descriptors, controls, and evidence.
- `Load`: demand or burden on a subject or resource.
- `Strain`: a response or condition under load.

These are data-bearing descriptions and compositional capabilities, not automatic calculations or behaviors. In particular, `Trace` stores trace entries; it does not promise that a carrier is observable or automatically traced. A future `IsTraceable` contract should only be introduced if a real, reusable capability contract emerges.

`Context` is a generic named value collection with no prescribed value schema. `Proto` carriers may compose it as ambient context, and `Phase` carries it directly. `Activity` carries `Exchange`; `Pulse` is an immediate, stateless `Behavior` prototype carrying `Signal`. These three are sibling environmental forms, not aliases for internal `State`, `Event`, and `Action`. Live Context and Signal values retain their original types and identity. The composite `phaseSnapshot()` and `pulseSnapshot()` methods are descriptive views that preserve those live values; `contextSnapshot()` and `signalSnapshot()` are the explicit portable-normalization boundaries.

`Event` and `State` remain existing concepts. Histories can later support selections of Phase, Shift, and Moment, but this foundation does not yet define a universal history query language or temporal segmentation policy.

## Resolution is not an operation result

`Resolution` records the outcome of resolving a reference, ambiguity, or candidate interpretation. It can retain alternatives, confidence, uncertainty, reasons, evidence, and provenance.

A service or process `Result` ordinarily describes the outcome of an operation. These concepts may be composed, but should not be collapsed or made to inherit from one another without a concrete shared contract. A result may contain a resolution when resolving something was part of the operation; many results will not require one.

Resolution confidence is optional and, when supplied, finite and bounded between zero and one. Prototype `integrity` is a separate intrinsic condition measure and remains unassessed (`null`) until explicitly set. Condition-record confidence defaults to zero and does not change boolean predicate evaluation. Confidence does not itself establish truth, evidence quality, trust, or authorization.

A `Resolution` is a portable value snapshot. Its value, alternatives,
uncertainty, reasons, evidence, and provenance are normalized when the
Resolution is constructed; later mutation of a supplied object does not mutate
the Resolution. Unsupported objects and resources are rejected rather than
retained as live references.

An operation may pass through execution, expectation, observation, and resolution without being required to complete every stage. An execution acknowledgment is not necessarily evidence of a postcondition. Missing observation is not evidence of absence; `VOID` represents confirmed absence, not unknown, inaccessible, or unobserved state.

## Programmatic composition

`Blueprint` remains the existing prototype for reusable patterns. `Macro` is an inspectable programmatic composition record for parameters, slots, operations, requirements, source expression, provenance, and optional expansion metadata.

Neither is a parser or interpreter. Parser-specific `MacroElement` remains separate. Macro expansion, grammar, scheduling, and execution belong to the downstream system that owns those policies.

Macros and Operations already provide the generic basis for recording
expectations and comparing them with observations through a supplied resolver.
The resolver owns comparison semantics; Develation does not prescribe a
universal evaluator. Training- and prediction-oriented projections, such as
those used by Automata, remain downstream models and are not equivalent to an
Operation expectation.

## Downstream integration map

The following are intended integration directions, not features claimed to be implemented by this branch. They should be pursued in separate, focused work with their own tests and design decisions.

### System

**Machine**
- Compose Strain, Risk, Load, and Flow descriptions where useful.
- Consider a Self designation for the machine's own perspective or subject reference.
- Consider whether a Machine is a root Domain in a particular system model; do not make every Machine a Domain by default.

**System**
- Relate System and Machine through shared or nested Domains and optional Lattice structures.
- Represent process relationships as graphs or other topologies, including parent/child flow, shared resources, and assets.
- Model bridges between System and FileSystem without requiring either to own the other's graph.
- Register Boundaries, Access contexts, and coordinate Bases at the appropriate scopes.
- Aggregate machine/service/system Load, Risk, Strain, and Flow only where the chosen model defines meaningful aggregation.

**Process**
- Use a Handle for cross-domain addressing and Identifiers for scoped names such as command names and PIDs.
- Treat PID as a process-domain identifier, not as universal identity.
- Consider load packets, trace packets, parent/child process references, spawned processes, and command relationships.
- Use Event and Trace records to support an auditable lifecycle. Decide separately whether a traceability capability contract is needed.

### Services

**Uri and Mapping**
- Let URI parsing expose a readable path and path segments for routing, calls, and transfers.
- Model URI relationships as Paths or graph edges where useful.
- Relate URI nodes, Locations, Boundaries, and application-level Domains without forcing every route to become a graph object.

**Request and Response**
- Consider Request as a Pulse or signal-bearing input where the semantics fit.
- Treat requests as Statements only when they contain a meaningful subject/predicate/relator/object structure; do not force every HTTP field into semantic grammar.
- Allow a Response to carry an optional Resolution when the payload includes a resolved target, interpretation, or ambiguity. Keep ordinary response payloads independent.

**Service and Application**
- Services may expose Strain, Risk, Load, and Flow descriptions and an optional Self perspective.
- Applications may aggregate those descriptions while retaining their sources and scope.
- Application-level Boundaries, Access contexts, and coordinate Bases should support distinct permissions over application behavior, files, processes, and other resources.
- A Request may be interpreted as a Signal or Statement by an Application, but that interpretation remains contextual and explicit.

**Deferred, Credentials, Authenticator, and Sessions**
- Mature Deferred around queue and asynchronous execution contracts without assuming a particular queue backend or scheduler.
- Credentials may carry Identifiers, Handles, and references to Access contexts or policies.
- Authenticator integrations may produce Recognition, Authentication, Trust, and Access-related records while preserving their distinct meanings.
- Sessions may represent Actors or Agents as application operators and record interactions among operators and the application. Session identity must not be confused with operator identity or process identity.

### Behavioral StateMachine

Explore whether prototypes and graph structures can standardize parts of StateMachine's internal representation and lifecycle. Keep transition execution, guards, scheduling, and policy with the behavioral engine. Reuse descriptive state/event/history contracts where they genuinely fit; do not force the state machine to become a generic graph interpreter.

## Interoperability rules for future work

1. **Reference, do not conflate.** Use Handles and Identifiers to connect representations; do not make unlike IDs interchangeable.
2. **Keep scope explicit.** A name or permission should declare the domain, basis, issuer, or boundary that gives it meaning.
3. **Preserve provenance.** When one representation is derived from another, retain the source and transformation where practical.
4. **Keep partial views partial.** A PID, URI, session, or user ID may expose only one projection of a richer subject.
5. **Keep descriptions separate from mechanisms.** Flow does not schedule; Trace does not log automatically; Risk does not score universally; AccessContext does not authorize; Resolution does not execute.
6. **Compose optionally.** Traits and records should be useful independently. Consumers choose which concepts to combine.
7. **Do not centralize prematurely.** No mandatory universal graph, ontology, runtime, evaluator, or object hierarchy is implied.
8. **Preserve domain freedom.** Downstream libraries may use their own models, algorithms, storage, protocols, and execution engines while interoperating through stable values and signatures.

## Compatibility notes in this foundation

- `HasCollectives::collectives()` is named `collectiveMemberships()` to avoid collision with `Domain::collectives()`.
- `Space::collections()` is replaced by `Space::collectiveGroups()`; no deprecated alias is retained.
- Predicate vocabulary is verbal; relational orientation belongs to Relator.
- Statement accepts the earlier Automata field names `behavior`, `relationship`, and `negation` at construction and compatibility accessors, while canonical serialization uses `predicate`, `relator`, and `negated`.
- VOID is a semantic classification only; no Void trait or class is provided.


## Operation, Macro, And Evidence Lifecycle

`Macro` remains declarative. Its CRUD factory describes one create, read,
update, or delete intent without performing I/O or assuming that the intended
postcondition was achieved.

`Prototypes\\Operation` is the optional execution coordinator. It accepts a
consumer-supplied executor, an optional observation callback, and an optional
implementation of the existing `Contracts\\Resolver`. It is not the same
thing as an internal behavioral `Action`: it coordinates a semantic
operation lifecycle and does not require a particular dispatch engine.

Execution completion is recorded independently from post-execution work.
Observation and resolution may be omitted; a resolver may also return
insufficient or contradictory evidence without changing the fact that the
executor completed. Operation trace records distinguish execution failure
from post-execution observation or resolution failure.

The first domain-specific resolver is
`Data\\Resolvers\\FileSystemResolver`. It compares expected and observed
Statements but does not perform filesystem inspection. The observer must
supply evidence appropriate to the access path and its limitations. A failed
or inaccessible inspection must not be translated into confirmed absence.


### Semantic binding and execution arguments

`Macro` exposes the common Statement terms directly: subject, predicate, relator, object, indirect object, and modality. These terms may retain live objects or values; the Macro declares their semantic roles without prescribing how an executor interprets them. Macro parameters/arguments are reusable defaults, while each `Operation::execute($arguments, $context)` call supplies run-specific overrides and a separate ambient context. Effective arguments are merged for that run only and are not written back into the Macro.

Callable executors receive the Macro, effective arguments, ambient context, and
Operation. Objects implementing `Contracts\\Executor` receive only the Macro,
arguments, and context; the contract intentionally does not couple domain
executors to the Operation coordinator. The optional observer receives the
result plus the same run arguments and context and may return one Statement, an
array of Statements, or null.

`Data\\Executors\\FileSystemExecutor` is the first domain executor. It interprets CRUD predicates and path subjects, accepts string or path-object subjects, can use an indirect object as a base location, and optionally confines resolution to a configured root. Its `observe()` method can be supplied as the Operation observer. `Data\\Resolvers\\FileSystemResolver` remains separate: it compares explicit Statements and does not perform filesystem I/O. This separation keeps semantic declaration, run binding, domain execution, observation, and resolution independently replaceable.


### Operation lifecycle guarantees

Operation's status describes execution only: `ready`, `blocked`, `running`,
`executed`, or `failed`. It does not encode observation or resolution
quality. A successful executor return marks the operation `executed`,
including when the returned value is null or false. An exception during
condition qualification or executor invocation marks the run `failed`; the
trace distinguishes `qualification.failed` from `execution.failed`. Both are
re-thrown. An observer or resolver exception
is also rethrown, but the status remains `executed`; the trace identifies the
specific failed stage.

The executor must be configured before execution. A missing executor raises
`LogicException` before a run is counted or traced. Conditions are evaluated
against separately namespaced `arguments.*` and `context.*` values. A blocked
attempt does not invoke the executor and does not consume Statements queued
with `addObservation()`.

Each admitted execution is a new run. Run arguments and context are replaced,
not accumulated; the Macro's declared arguments remain unchanged. Expectations
remain attached to the Operation. Observations, result, failure, and resolution
describe the latest run. The trace is cumulative, and `run_count` includes
blocked attempts.

Observation and resolution are independently retryable after execution:
`observe()` invokes only the observer, while `resolve()` invokes only the
resolver against the evidence currently retained. Neither method re-executes
the Macro. Repeated observation appends evidence. A successful retry clears a prior failure only when it succeeds at that
same stage; success in a different stage does not erase an unresolved failure.
A failed retry retains its exception and adds a stage-specific trace entry. Both methods require status `executed` and their
respective configured collaborator.

Recursive execution and replacement of lifecycle collaborators or expectations
while a callback is active are rejected. Observer output is validated rather
than silently filtered: only a Statement, an array of Statements, or null is
accepted. These guarantees keep execution acknowledgement, observation, and
resolution separate while making post-execution recovery explicit.


### Expectation, evidence, feedback, and cybernetic control

An Operation can participate in a feedback process without becoming a
controller. A Statement with expectation modality records a desired or
anticipated condition. The executor attempts the declared operation; an
observer returns Statements describing what it can establish; and a Resolver
evaluates those observations against the retained expectations.

The resulting Resolution is feedback: it may report a resolved,
contradictory, insufficient, or indeterminate relationship between expectation
and evidence. It may also carry reasons, evidence, provenance, uncertainty,
and optional confidence. It does not itself prescribe a corrective action.

A downstream policy or controller may use that feedback to adjust subsequent
arguments, context, expectations, or operations. This forms a cybernetic loop
of desired condition, action, observation, comparison, and adjustment. The
controller remains explicit and external; Operation does not autonomously
adapt, repeat domain actions, or infer a correction.

This distinction is important:

- **Expectation** describes what should or is anticipated to be true.
- **Execution** records that an executor returned successfully or failed.
- **Observation** records what an observer could establish through a particular
  access path.
- **Resolution** evaluates evidence relative to expectations.
- **Feedback** is the information available from that evaluation.
- **Control** is the separate policy that decides whether and how to adjust.

An execution acknowledgment is not proof of its postcondition. Missing or
inaccessible observation is not confirmed absence. A resolution status is an
assessment of available evidence, not a guarantee that the underlying domain
has reached a desired state.

The executable conditional example and lifecycle/feedback diagrams are
documented in `prototypes.md` under **Operations And Evidence Lifecycle**.


## Base-library architectural intentions and non-goals

Develation provides low-level interoperable contracts and compositional
capabilities. It should make downstream systems easier to build without
becoming the owner of their application architecture.

The foundation is intentionally composable, descriptive, explicit,
domain-neutral, and interoperable. Capabilities can be adopted independently;
semantic records describe meaning without silently executing policy; execution,
observation, resolution, feedback, delivery, and control remain distinct; and
downstream systems retain their own domain models and runtimes.

The foundation is not intended to provide a universal interpreter, scheduler,
message broker, controller, authorization engine, graph engine, simulation
runtime, or adaptive policy system. Those may be built by downstream
compositions, but they are not implied by the presence of descriptive
contracts.

### Responsibility boundaries

| Capability | Base-library responsibility | Consumer responsibility |
|---|---|---|
| Macro | Declare semantic intent and parameters | Interpret intent for a domain |
| Operation | Coordinate optional execution and evidence stages | Supply executor, observer, resolver, and policy |
| Statement | Carry a proposition or expectation | Establish domain meaning and evidence |
| Resolution | Represent an assessment | Decide whether and how to respond |
| Exchange | Describe an information transfer | Perform transport, delivery, and receipt handling |
| Phase / Activity / Pulse | Provide composable environmental behavior forms | Define domain transitions and runtime |
| Context | Carry named values | Define schema, ownership, and interpretation |
| Conditions | Qualify a candidate action or state | Enforce authorization and domain policy |
| Routines | Compose behaviors and subroutines | Choose dispatch, timing, and concurrency policy |

A capability should be promoted into the foundation only when it has a
reusable contract independent of one example's domain. Example convenience
must not become a hidden core requirement.
