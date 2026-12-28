<?php

namespace BlueFission\\Prototypes;

/**
 * Describes a typed connection between two subjects.
 *
 * A Relation records structural connectivity. Its type is a domain-defined
 * description of that connection, not a semantic relator or a claim about
 * the connection's truth. Semantic orientation and claims belong in
 * Statement.
 */
interface Relation extends \\JsonSerializable
{
    /** The subject at the originating end of the connection. */
    public function source(): mixed;

    /** The subject at the receiving end of the connection. */
    public function target(): mixed;

    /** A domain-defined label describing the kind of connection. */
    public function type(): string;

    /** Descriptive information about this particular connection. */
    public function metadata(): array;

    /** Return the canonical structural representation. */
    public function toArray(): array;
}
