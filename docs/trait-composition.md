# Trait Composition and Lifecycle Contracts

This document records the composition rules for the core object and behavioral traits. Traits provide capabilities; the consuming class remains the lifecycle owner.

## Core object composition

`Obj` is the reference composition root:

```text
Obj
├── HasPropertyState
├── HasProperties
└── Behaves
    └── Dispatches
```

- `HasPropertyState` declares property storage and flags. It does not initialize or finalize the host.
- `HasProperties` operates on the state declared by `HasPropertyState`. Its initializer is called only after behavioral dispatch is available.
- `Dispatches` owns behavior/handler collections and dispatcher-scoped initialization/finalization events.
- `Behaves` composes `Dispatches` and owns state, history, behavior execution, and the host-level behavioral lifecycle.
- `Obj` owns construction and explicitly initializes behavior before property storage. Capability traits must not add competing constructors or destructors.

## Initialization and failure policy

- Initialization is explicit and idempotent after successful completion.
- Dispatcher collections are marked initialized before the INITIALIZED notification. If one of those handlers throws, the exception propagates but the collections remain allocated and the notification is not replayed.
- Behavioral initialization is guarded against re-entrancy.
- If behavioral initialization throws, the host is marked as failed and cannot be safely initialized again. Construct a new host rather than retrying partially established state.
- Finalization is an at-most-once attempt. Finalization flags are set before notifying handlers; exceptions propagate.
- `Behaves::finalizeBehaves()` attempts dispatcher finalization even if a behavioral finalization handler throws. If both stages fail, the first exception is propagated.
- Finalization is explicit. A capability trait must not assume that PHP object destruction is an appropriate shutdown mechanism.

## Dynamic dispatch

- `HasProperties` and `Programmable` reject dynamic fallback calls to PHP constructor/destructor lifecycle names.
- Dynamic dispatch does not expose private or protected methods. A method reached through `__call()` must be public to be invoked as a method.
- `HasProperties` may expose a stored field by method-like access; this is a value lookup, not an invocation of the field's value. Arguments supplied to this field-backed lookup are ignored.
- `Programmable` task dispatch is unavailable until `initializeProgrammable()` completes. Learning, forgetting, assigning callable tasks, and invoking tasks all require that initialization.
- A trait that defines `__call()` overrides another trait or inherited `__call()`. Composition reviews must explicitly account for that precedence.

## Behavioral capability dependencies

### Configurable

`Configurable` expects a host that:

- Implements `IObj`.
- Has a parent class providing `field()` and `assign()`, which the trait delegates to with `parent::`.
- Provides behavioral methods `perform()`, `is()`, and `halt()`.

The interface check alone is not sufficient to establish the parent-class delegation contract.

### Programmable

`Programmable` composes `Configurable` and additionally requires behavioral initialization first:

1. The host constructor establishes its base state.
2. The host calls `initializeBehaves()`.
3. The host calls `initializeProgrammable()`.

Task storage is owned by `Programmable` and is initialized before configuration initialization events are emitted.

### StateMachine

`StateMachine` composes `Programmable`. Its allow/deny policy maps are keyed by active state names. A deny list blocks matching behaviors while that state is active; a non-empty allow list restricts that state to the listed behaviors. Policies from simultaneous active states are combined: any denial blocks, and every non-empty allow list must permit the behavior.

## Prototype capability dependencies

`PrototypeTools` is the shared substrate for the prototype trait family. It requires an `Obj` carrier and uses its underlying property store. Behavioral dispatch is optional and is used when the carrier provides it. Prototype traits should remain individually composable rather than being collapsed into one aggregate trait.

## Review checklist for new traits

Before adding or changing a trait, record:

1. Required host interfaces, parent methods, and other traits.
2. Storage fields owned by the trait versus fields supplied by the host.
3. Explicit initialization and finalization responsibilities.
4. Magic methods defined by the trait and any method-precedence conflicts.
5. Whether repeated initialization, re-entrancy, and handler exceptions are safe.
6. Tests for the trait alone and in its intended composed host.
