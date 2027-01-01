<?php

namespace BlueFission\\Semantics;

/**
 * Verbal predicates used to express what a statement says about its subject.
 *
 * Predicates are not comparison operators or relational prepositions.
 * Relational constructions belong to Relator; for example, containment,
 * location, direction, membership, agency, and derivation should be expressed
 * through the appropriate Relator rather than duplicated as predicate verbs.
 *
 * These tokens remain descriptive vocabulary. This class does not attempt to
 * execute, prove, or infer the truth of a predicate.
 */
final class Predicate
{
    public const IS = 'is';
    public const HAS = 'has';
    public const EXPECTS = 'expects';
    public const OBSERVES = 'observes';
    public const CAPTURES = 'captures';
    public const RESEMBLES = 'resembles';
    public const SUPPORTS = 'supports';
    public const CONTRADICTS = 'contradicts';
    public const CAUSES = 'causes';
    public const AFFECTS = 'affects';
    public const RAISES = 'raises';

    /**
     * Return the canonical verbal predicate vocabulary.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::IS,
            self::HAS,
            self::EXPECTS,
            self::OBSERVES,
            self::CAPTURES,
            self::RESEMBLES,
            self::SUPPORTS,
            self::CONTRADICTS,
            self::CAUSES,
            self::AFFECTS,
            self::RAISES,
        ];
    }

    /**
     * Check whether a token is one of the recognized verbal predicates.
     */
    public static function isKnown(string $predicate): bool
    {
        return in_array($predicate, self::all(), true);
    }
}
