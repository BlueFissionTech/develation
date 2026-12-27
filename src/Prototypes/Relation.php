<?php

namespace BlueFission\\Prototypes;

/**
 * Describes a typed connection between two addressable subjects.
 *
 * A Relation records connectivity and orientation; it does not assert that
 * the connection is true, authorize access, or define how it is traversed.
 * Semantic claims belong in Statement.
 */
interface Relation extends \\JsonSerializable
{
    /** The subject at the originating end of the relation. */
    public function source(): mixed;

    /** The subject at the receiving end of the relation. */
    public function target(): mixed;

    /** A domain-defined label describing the kind of connection. */
    public function type(): string;

    /** Optional semantic orientation, such as from, to, in, or through. */
    public function relator(): ?string;

    /** Descriptive information about this particular connection. */
    public function metadata(): array;

    /** Return the canonical structural representation. */
    public function toArray(): array;
}
