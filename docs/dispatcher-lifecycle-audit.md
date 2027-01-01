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

The existing dispatcher test suite already covers explicit, idempotent dispatcher finalization. The terminal composition regression now exercises Container construction and styled child composition. The reported full suite is green.

Future lifecycle changes should add focused tests for the exact contract being changed, particularly:
- initialization notification failure and retry behavior;
- behavioral-versus-dispatcher lifecycle event metadata;
- subclass `init()` hooks that must run before property initialization;
- explicit finalization ownership for resource-bearing objects.

Do not add automatic destructor-based finalization without a demonstrated ownership requirement. Resource-bearing classes should retain explicit, deterministic shutdown paths.

## Recommended boundary

Keep the current capability split:

- `Dispatches` owns event/handler collections and dispatch.
- `Behaves` adds behavior registration, state, and history.
- `HasProperties` owns dynamic property operations but depends on a host-provided notification mechanism.
- Concrete hosts own initialization order and explicit shutdown.

The audit does not justify merging these capabilities or making every property-bearing object behavioral by default.
