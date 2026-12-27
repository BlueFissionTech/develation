<?php

namespace BlueFission\Semantics;

/**
 * Canonical root classification tokens shared across Develation systems.
 *
 * These are foundational vocabulary anchors, not a complete ontology.
 * They are semantic terms, not PHP capabilities, traits, classes, or
 * executable operators. In particular, VOID names the semantic condition of
 * absence (including null, empty, unavailable, deleted, or uninstantiated
 * states); it is not a construct that an instantiated object can acquire.
 * Taxonomy registries may attach richer, domain-specific definitions to
 * these tokens without changing their names or canonical ordering.
 *
 * The sequence is intentional and must remain stable for consumers that
 * enumerate, serialize, or map the root vocabulary.
 */
final class Classification
{
    public const DOMAIN = 'domain';
    public const NODE = 'node';
    public const PATH = 'path';
    public const HANDLE = 'handle';
    public const BOUNDARY = 'boundary';
    public const ACCESS = 'access';
    public const EVENT = 'event';
    public const SIGNAL = 'signal';
    public const STATE = 'state';
    public const TRACE = 'trace';
    public const MOMENT = 'moment';
    public const LINK = 'link';
    public const SHIFT = 'shift';
    public const FLOW = 'flow';
    public const VOID = 'void';
    public const MODEL = 'model';
    public const SELF = 'self';
    public const VALUE = 'value';
    public const RISK = 'risk';
    public const LOAD = 'load';
    public const STRAIN = 'strain';
    public const RESOLVE = 'resolve';

    /**
     * Return all root tokens in their canonical sequence.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::DOMAIN,
            self::NODE,
            self::PATH,
            self::HANDLE,
            self::BOUNDARY,
            self::ACCESS,
            self::EVENT,
            self::SIGNAL,
            self::STATE,
            self::TRACE,
            self::MOMENT,
            self::LINK,
            self::SHIFT,
            self::FLOW,
            self::VOID,
            self::MODEL,
            self::SELF,
            self::VALUE,
            self::RISK,
            self::LOAD,
            self::STRAIN,
            self::RESOLVE,
        ];
    }

    /**
     * Check whether a value is one of the canonical root tokens.
     */
    public static function isKnown(string $token): bool
    {
        return in_array($token, self::all(), true);
    }
}
