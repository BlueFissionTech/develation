# Dispatcher and Behavioral Lifecycle Audit

**Branch:** `general-fixes-2026`  
**Audit scope:** dispatcher composition, initialization order, property/behavior dependencies, and explicit finalization.

## Summary

The Container dispatcher regression is resolved. The full PHPUnit suite was subsequently reported green: 1,574 tests, 8,675 assertions, 44 skipped, no failures or errors.

The audit found no additional production class with the same missing-`IDispatcher` declaration among the reviewed direct `Dispatches` consumers. It did identify redundant dispatcher composition in two `Obj` subclasses. Those redundant compositions and their second initialization calls have been removed from `Parsing\\Block` and `Parsing\\Element`; both inherit the dispatcher capability from `Obj` through `Behaves`.

No broader lifecycle refactor is warranted by the current evidence.

## Capability contracts

| Capability | Required host contract | Initialization responsibility |
|---|---|---|
| `Dispatches` | `IDispatcher` | Host calls `initializeDispatches()` after required host state is established. |
| `Behaves` | `IBehavioral` and dispatcher contract | Host calls `initializeBehaves()`; this initializes Dispatches and behavioral state. |
| `HasProperties` | Property state plus the behavioral/dispatcher methods it calls | Host establishes the dispatcher before `initializeProperties()`. |
| `Drawable` | Property state and dispatcher support for property notifications | Concrete drawable host initializes Dispatches before invoking the aliased Drawable constructor. |

The traits provide implementation; they do not independently make a consuming class satisfy the relevant interface. This is now explicitly respected by `Container`, which implements both `IDrawable` and `IDispatcher`.

## Reviewed composition and initialization paths

### Behavioral base

`Obj` composes `HasPropertyState`, `HasProperties`, and `Behaves`. Its constructor establishes property configuration, calls `initializeBehaves()`, and only then calls `initializeProperties()`.

`Behaves` composes `Dispatches`. Its initialization sequence is:

1. Initialize dispatcher collections.
2. Create behavior history and state collections.
3. Register built-in and host-overridable behaviors through `init()`.
4. Enter the draft and initializing states.
5. Emit the behavioral initialized event.

This ordering means an overridden `init()` executes during the parent `Obj` constructor, after behavioral collections exist but before property storage is initialized. Current reviewed overrides in `Response` and `Storage` register behaviors and establish behavioral state; they do not require initialized dynamic property storage at that point. New overrides must preserve that constraint.

### Direct dispatcher hosts

The reviewed direct consumers include:

- `Cli\\Output\\Components\\Container`
- `Cli\\Output\\Components\\Text`
- `Cli\\Output\\Components\\Screen`
- `Data\\File`
- `Parsing\\Parser`
- `Parsing\\Evaluator`
- `System\\System`
- `System\\Process`
- `Val`

These declare `IDispatcher` and initialize dispatcher collections in their constructors. The three drawable components initialize Dispatches before invoking the aliased `Drawable` constructor. This is required because `Drawable` initializes property storage, which relays property changes through the host dispatcher.

### Inherited dispatcher hosts

`Parsing\\Block` and `Parsing\\Element` extend `Obj`, which already supplies `IDispatcher` through `Behaves`. Their direct `Dispatches` composition and subsequent `initializeDispatches()` calls were redundant. They have been removed. The inherited implementation remains their dispatcher implementation.

## Initialization and finalization semantics

### Dispatches

- Initialization is idempotent while the capability remains initialized.
- The initialized flag is set before the initialized notification is emitted.
- Finalization is explicit and idempotent.
- Finalization is at-most-once: its flag is set before notifying handlers.
- Finalization does not clear collections or make the capability reusable. The current lifecycle is terminal rather than restartable.

A notification handler exception during dispatcher initialization can therefore propagate while leaving the dispatcher collections initialized. A retry will not emit the notification again. This is a meaningful policy choice, not silently treated as a successful notification. It should remain explicit in tests and documentation.

### Behaves

- Initialization failure is recorded; unsafe retry is rejected.
- Finalization attempts behavioral notifications and dispatcher finalization even if one notification path throws.
- Finalization is explicit; ordinary PHP object destruction is not treated as a substitute for capability shutdown.
- Behavioral and dispatcher lifecycle notifications use the same event names but carry distinct `Meta.data.capability` values. For example, `FINALIZED` can be emitted once for `behaves` and once for `dispatches`. Consumers should inspect metadata when they need capability-specific meaning.

## Findings and disposition

| Finding | Disposition |
|---|---|
| Container composed Dispatches without implementing IDispatcher | Fixed in the preceding commit. |
| Container's Drawable initialization previously ran without a ready dispatcher | Fixed by initializing Dispatches before the Drawable constructor. |
| Block and Element redundantly composed Dispatches despite inheriting it from Obj | Removed; no behavioral redesign. |
| Drawable's property substrate depends on a dispatcher supplied by the concrete host | Documented contract; current concrete drawable hosts satisfy it. |
| Obj invokes the overridable `init()` hook before property initialization | Existing lifecycle design retained. Overrides must not assume dynamic properties are initialized. |
| Dispatches initialization notification can throw after the initialized flag is set | Documented as at-most-once initialization behavior; no policy change made. |
| Container does not declare `IObj`, unlike Text and Screen, despite using the property substrate | Left open as an API-surface consistency question. `IDrawable` does not currently require `IObj`; changing that contract requires a separate decision. |

## Regression coverage

The existing dispatcher test suite covers explicit, idempotent dispatcher finalization. `DispatcherLifecycleTest` now adds focused coverage for:
- initialization notification failure, propagation, and the at-most-once retry contract;
- dispatcher initialization/finalization metadata;
- the distinct `behaves` and `dispatches` lifecycle notifications emitted by a composed behavioral host.

The terminal composition regression exercises Container construction and styled child composition. The full suite was green before these new lifecycle tests were added; the new focused tests and full suite must now be run locally.

Do not add automatic destructor-based finalization without a demonstrated ownership requirement. Resource-bearing classes should retain explicit, deterministic shutdown paths.

## Recommended boundary

Keep the current capability split:

- `Dispatches` owns event/handler collections and dispatch.
- `Behaves` adds behavior registration, state, and history.
- `HasProperties` owns dynamic property operations but depends on a host-provided notification mechanism.
- Concrete hosts own initialization order and explicit shutdown.

The audit does not justify merging these capabilities or making every property-bearing object behavioral by default.


## Follow-up lifecycle verification

The notification-failure test deliberately preserves the current policy: dispatcher collections are initialized before observers are notified. If an observer throws, the exception propagates, but the dispatcher remains initialized and a subsequent initialization call does not retry the notification. The capability remains usable. This is an at-most-once notification contract, not an all-or-nothing initialization transaction.

The metadata tests establish that lifecycle event names are shared across capability layers while `Meta.data.capability` identifies the layer. Consumers that subscribe to `INITIALIZED` or `FINALIZED` on a composed host may receive both events and should discriminate by metadata when that distinction matters.
