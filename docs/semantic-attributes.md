# Semantic Attributes

Develation's semantic vocabulary can be attached to PHP declarations using
native attributes. These attributes make existing semantic distinctions
discoverable through Reflection without requiring annotated code to inherit
from a semantic base class, implement a new interface, or participate in
automatic registration.

## Prototype classifications

Use `BlueFission\Semantics\Attributes\Prototype` to describe a class,
trait, method, or property as having one or more prototype classifications.
The value is a token from `BlueFission\Semantics\Classification`, or a
consumer-defined term registered in a `Taxonomy`.

```php
use BlueFission\Semantics\Attributes\Prototype as PrototypeTag;
use BlueFission\Semantics\Classification;

#[PrototypeTag(Classification::BOUNDARY)]
trait Boundary
{
    // ...
}

#[PrototypeTag(Classification::SIGNAL)]
trait Signal
{
    // ...
}
```

The attribute is repeatable. A declaration can carry multiple classifications;
a method or property can be classified independently of its containing class.
Canonical tokens can be identified with `isCanonical()`. Custom taxonomy
terms remain valid because Taxonomy intentionally permits consumer-owned
definitions.

## Predicate methods

Use `BlueFission\Semantics\Attributes\Predicate` to describe the
predicate represented by a method. Predicate values are checked against the
canonical `Semantics\Predicate` vocabulary.

```php
use BlueFission\Semantics\Attributes\Predicate as PredicateTag;
use BlueFission\Semantics\Predicate;

#[PredicateTag(Predicate::IS)]
public function isComplete(): bool
{
    // ...
}
```

Predicate attributes are repeatable. A resolver can inspect the method's
attributes and signature, then decide whether the method is a valid candidate
for a requested predicate. The attribute does not establish that the method
is safe, pure, callable in the current context, or semantically correct; those
remain resolver and invocation-policy responsibilities.

## Resolution pattern

A resolver can inspect declarations using Reflection:

- Class attributes identify prototype classifications directly.
- Trait attributes describe reusable capabilities. A resolver examining a
  class that composes such a trait should inspect `ReflectionClass::getTraits()`
  and read the trait's attributes; PHP does not copy trait-level attributes
  onto the consuming class.
- Method and property attributes add more specific classifications.
- Predicate method attributes identify candidate predicate implementations.
- Parameter and return types, visibility, staticness, and other signature
  details remain available from Reflection for compatibility checks.

This keeps semantic identity separate from execution policy. A Macro can
describe the requested classification and predicate; a resolver can discover
candidate carriers and methods, compare signatures, and invoke only a
candidate accepted by its own policy. Develation does not impose one global
resolver, automatic method invocation, or implicit registration.

## Canonical predicate vocabulary

Predicate terms are present-tense verbs. The canonical vocabulary includes
`is`, `has`, `expects`, `observes`, `captures`, `resembles`,
`supports`, `contradicts`, `causes`, `affects`, and `raises`.
Relational constructions such as containment, location, direction, membership,
agency, and derivation remain the responsibility of `Relator`.

Attributes are metadata only. They do not modify the behavior of a target,
create inheritance relationships, or cause a class or method to be invoked.
