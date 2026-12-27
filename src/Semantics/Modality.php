<?php

namespace BlueFission\\Semantics;

/**
 * Canonical modality vocabulary used to describe the state or force of a
 * statement within a system.
 *
 * These are nominal modality terms, not grammatical inflections and not
 * claims that a proposition has been proven. In particular, ASSERTION names
 * a modality/state category; it must not be rewritten as ASSERTED.
 *
 * The order returned by all() is intentional and is the canonical sequence
 * for consumers that enumerate, serialize, display, or map these modalities.
 * No historical or linguistic aliases are provided here.
 */
final class Modality
{
    /** A statement is presented as an assertion. */
    public const ASSERTION = 'assertion';

    /** A statement expresses a requirement. */
    public const REQUIREMENT = 'requirement';

    /** A statement expresses permission. */
    public const PERMISSION = 'permission';

    /** A statement expresses an available capability. */
    public const CAPABILITY = 'capability';

    /** A statement expresses a propensity or disposition. */
    public const PROPENSITY = 'propensity';

    /** A statement expresses a specification. */
    public const SPECIFICATION = 'specification';

    /** A statement expresses an expectation. */
    public const EXPECTATION = 'expectation';

    /** A statement expresses an imperative. */
    public const IMPERATIVE = 'imperative';

    /** A statement expresses an operation. */
    public const OPERATION = 'operation';

    /**
     * Return the canonical modality tokens in their defined semantic order.
     *
     * Do not alphabetize this list: its order is part of the vocabulary
     * contract and is intentionally shared with downstream systems.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::ASSERTION,
            self::REQUIREMENT,
            self::PERMISSION,
            self::CAPABILITY,
            self::PROPENSITY,
            self::SPECIFICATION,
            self::EXPECTATION,
            self::IMPERATIVE,
            self::OPERATION,
        ];
    }

    /**
     * Determine whether a token belongs to the canonical vocabulary.
     *
     * Matching is exact. Unknown values and legacy synonyms are not silently
     * normalized because that could change the meaning of a statement.
     */
    public static function isKnown(string $token): bool
    {
        return in_array($token, self::all(), true);
    }
}
