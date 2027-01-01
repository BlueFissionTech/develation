# Information Contracts and Composability Audit

**Branch:** `general-fixes-2026`  
**Scope:** Shared contracts, trait composition, dependency direction, substitutability, dependency injection, extensibility, and graceful implementation across information-bearing abstractions.

## Purpose

Develation's contracts are not intended merely to make classes look alike. They provide common points of interaction across different forms of information so consumers can accept, inspect, transform, relay, compose, and extend concrete implementations without depending on their internal classes.

The design target is **consistent capability contracts, not one universal information interface**. Values, property-bearing objects, collections, behavioral hosts, storage providers, and semantic prototypes have different responsibilities. Their contracts should be similar where the interaction is genuinely similar, and distinct where the semantics differ.

A useful abstraction should make a real dependency explicit, reduce knowledge required by a consumer, and preserve meaningful behavior when an implementation is substituted. A shared name or method signature alone is insufficient.

## Current architecture observed

| Layer | Existing contract / mechanism | Responsibility |
|---|---|---|
| Value objects | `IVal`, `Val`, `Arr`, `Str`, `Num`, `Flag`, and related types | Typed or generic value handling, mutation, validation, snapshots, and change notifications |
| Property-bearing objects | `IObj`, `Obj`, `HasPropertyState`, `HasProperties` | Named fields, typed field values, constraints, and property notifications |
| Collections | `ICollection`, `Collection`, specialized collections | Named or ordered groups of values and objects |
| Event dispatch | `IDispatcher`, `Dispatches` | Behavior registration, handler registration, dispatch, and event relay |
| Stateful behavior | `IBehavioral`, `Behaves` | Behavior execution, state, history, and lifecycle |
| Prototype capabilities | Traits such as `Signal`, `Context`, and `HasConditions` | Composable semantic capabilities without forcing a common concrete base class |
| Provider/mount capabilities | Storage contracts and `IMountable` | Access to external or mounted information without forcing all providers to expose the same backend API |

This layering is directionally sound. It already supports composition rather than requiring every information-bearing class to inherit from one large base class.

## Findings

### 1. Contracts should describe the consumer-facing capability, not the implementation family

**Positive:** `IVal`, `IObj`, `ICollection`, `IDispatcher`, and `IBehavioral` provide separate interaction surfaces. `Obj` composes property and behavioral capabilities rather than making every `IVal` behavioral or every collection an object.

**Risk:** Some interfaces currently mix core instance behavior with convenience, lifecycle, or factory concerns. This makes a contract harder to implement outside the library and can force consumers to depend on methods they do not need.

**Direction:** Keep capability boundaries separate. Prefer small interfaces that describe stable operations required by consumers. Compose those interfaces where a concrete type genuinely supports multiple capabilities.

### 2. IVal combines several distinct responsibilities

The current `IVal` includes:
- Live value access and mutation (`val`, `clear`, `cast`).
- Snapshot/history operations (`snapshot`, `recall`, `reset`, `delta`).
- Validation and constraints (`_is`, `_isValid`, `_constraint`).
- Instance copying and reference binding (`copy`, `as`, `ref`).
- Static construction and global registry conveniences (`make`, `grab`, `use`, `slot`, `grp`).

These operations are related in the current value-object family, but they are not one indivisible capability. In particular, static factory/registry methods make `IVal` less convenient as a dependency-injection boundary: an injected `IVal` represents an existing value, while creating an `IVal` requires static methods on the interface or knowledge of a concrete class.

**Direction:** Preserve `IVal` as the established value-object contract for now. Evaluate splitting factory/creation, snapshot/history, and validation capabilities only where real consumers need those narrower contracts. Do not remove existing methods or create speculative interfaces in this audit phase.

### 3. IObj is intentionally smaller than HasProperties, but its boundary is under-described

`IObj` currently guarantees only `field()`, `clear()`, and `assign()`. `HasProperties` additionally exposes constraints, field configuration, and value-object exposure, and depends on a larger runtime substrate.

That small interface is not inherently a defect: it may be the right minimal contract for a field-addressable object. The problem is that the trait's actual host requirements are broader than the public contract suggests.

`HasProperties` currently depends directly on:
- Property state declared by `HasPropertyState`.
- Dispatcher methods such as `echo()` and `trigger()`.
- Concrete static helpers and factories including `Val::is()`, `Arr::is()`, `Arr::use()`, `Flag::make()`, and `ValFactory::make()`.

The dispatcher dependency is an intentional capability composition. The static value helpers and factory are tighter dependencies, but the factory path has an existing extension seam: `ValFactory::make()` passes its selected class through `DevElation::apply(null, $class)`. When the global hook system is active, a caller-scoped filter can replace that class. This is not equivalent to constructor injection, but it is a deliberate library-level extension mechanism and should be evaluated on its own terms rather than dismissed as an unreplaceable static call.

Current direct factory consumers include `Obj` property initialization and `Data\\Schema` value construction; `Val::make()` also routes through `ValFactory`. That is a small, coherent construction boundary, not yet evidence of a broad consumer need for a new factory interface.

**Direction:** Document the actual host requirements and preserve the existing `DevElation` filter extension point. Do not introduce a second factory abstraction merely because the current factory is static. Revisit injection only if concrete consumers need independent factory instances, isolated construction policies, or deterministic per-object substitution that the existing hook mechanism cannot provide. Do not expand `IObj` to expose every method in `HasProperties` by default.

### 4. Specialized registries reuse collection mechanics, but do not share the full keyed-collection meaning

The specialized behavioral collections are not arbitrary `Collection` variants:

- `BehaviorCollection` is a behavior registry. It appends behaviors, prevents duplicate names, and resolves a behavior by its name. Its optional second `add()` argument is currently unused.
- `HandlerCollection` is an ordered handler registry. It appends handlers, assigns priority, sorts by priority, and resolves a name to *all* matching handlers.
- `Collection` is a general keyed collection. Its second `add()` argument is a key and `get()` resolves that key.
- `Group` and `Hierarchical` also extend `Collection`, but their overrides retain the keyed collection model while adding type conversion or parent/label relationships.

The commonality is real: ordered storage, iteration, contents, and mutation mechanics. The differences are also real: registry identity, duplicate policy, priority, and lookup cardinality. The inheritance therefore appears to be reuse of a concrete storage mechanism, not a claim that all specialized registries are interchangeable as keyed collections.

There is still a contract seam worth making explicit. `BehaviorCollection` and `HandlerCollection` inherit `ICollection` through `Collection`, although their `get()` and `add()` semantics do not fully match the keyed-label description in `ICollection`. This matters most to consumers that accept an `ICollection` and expect key-addressed behavior. It does not, by itself, prove that the specialized classes should be rewritten using composition.

**Direction:** Preserve the domain-specific registry semantics. First map actual consumers of `ICollection` and the specialized registry types, and identify whether any consumer relies on keyed lookup or the second `add()` argument. If the shared contract is only used for genuinely common operations such as `contents()`, `add()`, or `remove()`, clarify that capability boundary rather than forcing registry semantics into `Collection`. If consumers need keyed semantics, keep that contract on the general collection family and give registries a narrower or distinct contract only where the code demonstrates that need. Do not replace inheritance merely to satisfy a generic preference for composition.
### 5. Behavioral contracts need signature and dependency review

`IDispatcher` describes registration, dispatch, and relay-like behavior, but currently requires the legacy `echo()` method while the implementation has `relay()` as the clearer operation and retains `echo()` as a compatibility alias.

`IBehavioral::perform()` declares no parameters even though the implementation consumes a behavior and optional context through variadic argument handling. Its contract therefore does not communicate the operation it actually supports. The interface also leaves several argument and return types unspecified.

**Direction:** Normalize the documented signatures around actual public behavior, preserving compatibility where possible. Decide separately whether `echo()` remains a required interface method or becomes a compatibility method on the implementation. Avoid silently breaking external implementers.

### 6. Traits are reusable implementation capabilities, not self-contained contracts

The lifecycle audit demonstrated this clearly:
- `Dispatches` must be paired with `IDispatcher`.
- `Behaves` composes `Dispatches` and must be paired with `IBehavioral` and dispatcher contracts.
- `HasProperties` requires property state and notification methods from its host.
- Concrete hosts determine initialization order.

This is a useful pattern when the required host surface is explicit. It becomes fragile when trait requirements are only discoverable by reading implementation details or when traits call global static factories that cannot be substituted.

**Direction:** Document trait host requirements as contracts. Add focused contract tests for representative host compositions. Do not add constructors to traits or rely on trait initialization order being automatic.

### 7. Prototype capabilities should remain orthogonal

`Signal` and `Context` both support heterogeneous information while preserving live values and providing explicit snapshots. `HasConditions` adds evaluation behavior without dictating the host's overall object model.

This supports composability: an object can adopt the capabilities it needs without inheriting an all-purpose semantic base. There is some repeated snapshot-normalization logic between `Signal` and `Context`; it may eventually justify a shared utility if additional prototypes need the same exact conversion rules.

**Direction:** Keep these capabilities orthogonal. Before extracting common snapshot machinery, establish a stable snapshot contract and verify the semantics for `IVal`, dates, enums, serializable objects, resources, and opaque objects. Avoid a universal `Information` or `Data` class.

### 8. Dependency injection should follow actual dependency direction

Current examples show both good and weaker patterns:

- Good: `initializeDispatches(?HandlerCollection $handlers)` accepts a handler collection, allowing a caller to supply registrations.
- Good: storage providers can accept externally created connections and preserve caller ownership.
- Weaker: `HasProperties` directly invokes static factories for value creation and normalization.
- Weaker: some contracts require static global instance/registry methods, which are not naturally injectable.
- Risk: inheriting a specialized collection can expose a wider base API whose semantics the subtype does not preserve.

**Direction:** Prefer constructor or explicit initialization injection for replaceable collaborators. Keep static convenience APIs at the edges; do not make them the only route to core functionality. Inject stable collaborators, not every primitive or internal implementation detail.

## Provisional design principles

1. **Common interaction, distinct meaning.** Similar information forms should expose comparable operations where semantics align, not be forced into identical APIs.
2. **Capabilities compose.** Concrete objects may implement multiple small contracts; traits provide reusable implementation without becoming hidden base classes.
3. **Dependencies are explicit.** A trait's host requirements and a class's collaborators should be discoverable and testable.
4. **Substitution must preserve semantics.** Matching signatures are insufficient if argument meaning or return shape changes.
5. **Concrete behavior remains available.** Abstraction must not erase useful specialized behavior or force provider-specific APIs into false uniformity.
6. **Factories are replaceable.** Static conveniences should not prevent injected construction where construction is a real dependency.
7. **Lifecycle is capability-scoped.** Initialization and finalization of a behavior, property store, payload, connection, and process are not interchangeable events.
8. **No speculative universal base.** Do not create a universal information interface, data class, or semantic parent merely to maximize nominal uniformity.

## Recommended audit sequence

### Phase 1 — Contract inventory and semantic compatibility
- Map each interface to its concrete implementers and consumer use.
- Identify signature drift, semantic drift, optional/required methods, and static/global dependencies.
- Add contract tests for stable shared behavior.
- Record findings without broad API changes.

### Phase 2 — Dependency boundaries
- Trace factories, registries, singleton access, static helpers, and constructor-time dependencies.
- Separate essential internal convenience from collaborators that should be injectable.
- Establish the smallest useful factory/provider contracts only where multiple consumers justify them.

### Phase 3 — Composition and inheritance
- Review inheritance where subclasses change base method semantics, particularly specialized collections.
- Prefer composition or focused contracts when substitutability is not real.
- Preserve concrete extension points and backwards compatibility.

### Phase 4 — Documentation and implementation
- Document canonical contracts, host requirements, extension points, and lifecycle boundaries.
- Apply only evidence-backed changes.
- Run focused contract tests and the full PHPUnit suite after each coherent change set.

## Scope limits

This audit does not propose a new universal information model, replace the current value-object family, or flatten provider-specific APIs. It does not assume every information-bearing object should be an `Obj`, every value should be behavioral, or every provider should expose the same operations.

The goal is a library where abstractions make complex concrete designs easier to build and extend—not a library where every concrete design has to conform to an abstraction that is broader than its actual responsibility.


## Downstream consumer evidence — collection contracts

The review was extended beyond Develation to the named ecosystem consumers. The repositories were inspected at their current default branches; where code search returned no indexed matches, that absence is not treated as proof that a repository has no collection usage.

### Automata

Automata provides the clearest evidence for the intended specialized-collection pattern:

- `OrganizedCollection` extends Develation's `Collection`, explicitly implements `ICollection`, and delegates weighted storage/ranking to Chronicler's `WeightedCollection`.
- It preserves keyed operations (`get`, `has`, `add`, `remove`, `clear`) while adding weight, decay, sorting, statistics, and synchronized collection contents.
- `OrganizedBehaviorCollection` specializes the same mechanism with behavior-name identity and duplicate prevention.
- `OrganizedHandlerCollection` specializes it with priority assignment and behavior-name lookup returning multiple handlers.

This is important counter-evidence to a simplistic "subclasses must preserve every base semantic" conclusion. The ecosystem deliberately builds domain-specific registries on top of the collection substrate. The specialized classes retain useful collection storage and traversal while adding a domain-facing lookup model. The boundary is not perfectly substitutable for every keyed operation, but it is also not accidental inheritance.

The newer Chronicler `WeightedCollection` is injected into `OrganizedCollection` and owns the ranking data. This is a good example of the ecosystem's actual style: inheritance for the collection-facing surface, composition for a distinct algorithmic/storage responsibility.

### BlueCore

BlueCore uses `Collection` directly for application plans, migration histories, installation stages, model data, and other internal ordered/keyed data transformations. These usages commonly construct a concrete `Collection` locally and chain operations such as `map`, `filter`, `sort`, and `toArray`. They do not establish a need for every such consumer to accept `ICollection`.

One consumer does accept `ICollection`: `AddOnManager` checks `$records instanceof ICollection` and then calls `$records->toArray(true)`. However, `toArray()` is not declared by `ICollection`. The concrete `Collection` implementation provides it, but the interface does not guarantee it. This is a real contract mismatch at a consumer boundary: the code narrows by one interface and then assumes a method outside that interface.

This is stronger evidence for clarifying the interface's guaranteed operations than the mere existence of specialized subclasses. The appropriate repair may be to use the method actually promised by `ICollection` (for example, `contents()`) or to declare a distinct conversion capability if array conversion is genuinely part of the intended contract. The decision should preserve the semantics of the records being normalized; it should not be made solely to align method names.

### Chronicler, Synematic, Presence, and Opus

The current repository metadata confirms Chronicler and Synematic depend on Develation, while Opus builds on BlueCore and the wider package ecosystem. Searches for direct `ICollection` references in Chronicler, Synematic, Presence, and Opus did not return indexed source matches. Opus's standards explicitly distinguish `Arr` for array/path operations from `Collection` for collection semantics and object lists, which supports retaining the concrete collection abstraction where it fits.

Search indexing is incomplete for some repositories, including private repositories. Therefore these results are not a complete inventory of all runtime collection consumers. They are sufficient to establish that:
- Automata deliberately extends and specializes the collection model.
- BlueCore mostly consumes concrete `Collection` operations and exposes one identifiable interface/method mismatch.
- Opus's own standards already articulate a domain distinction between array values and collection objects.
- No evidence currently justifies replacing the collection hierarchy wholesale or adding a generic collection abstraction above it.

### Revised collection conclusion

Do not remove `BehaviorCollection` or `HandlerCollection` inheritance merely because their registry lookup differs from keyed dictionary lookup. Their domain semantics are deliberate and have a direct analogue in Automata.

The next implementation-level target is narrower: audit every place that accepts `ICollection` and verify that it only calls methods declared by that contract. Separately document which specialized collection methods intentionally redefine the meaning of `get()` and `add()`. If a consumer needs only traversal or conversion, it should depend on that actual capability rather than infer it from a broader collection name.

No collection production API change is recommended from this evidence alone.

## DevElation hook clarification

`DevElation::apply(null, $value)` is not merely a static global shortcut around a factory. When hooks are active, it generates a caller-scoped hook name from the calling class and method, allowing a specific mechanism to be customized without requiring every caller to pass an explicit hook identifier. This is deliberately analogous to WordPress's dynamically named hooks and filters.

For `ValFactory::make()`, the selected class is passed through this filter seam. The hook system is therefore part of the library's extensibility architecture, not an incidental workaround for static construction. It provides broad customization at mechanism boundaries while remaining inactive by default.

This changes the earlier assessment: static factory calls routed through `DevElation::apply()` should not be classified as inherently non-injectable or unreplaceable. The correct audit question is whether the generated hook boundary is sufficiently precise, discoverable, deterministic, and testable for the intended customization. A separate injectable factory should be considered only for a distinct requirement—such as independent per-instance policies or concurrent isolated construction contexts—not as a replacement for the existing global hook model.
