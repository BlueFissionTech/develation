<?php

namespace BlueFission\Semantics;

/**
 * Canonical root classification tokens shared by Develation compositions.
 *
 * Root tokens identify foundational kinds of structure, identity,
 * occurrence, context, evaluation, and resolution. They are vocabulary
 * anchors, not an exhaustive ontology and not instructions to classify every
 * object. A taxonomy may register richer definitions against these tokens.
 *
 * Keep the order stable: it groups the vocabulary by conceptual progression
 * and is intended to remain consistent across downstream systems.
 */
final class Classification
{
    /** Shared world or contextual structure. */
    public const DOMAIN = 'domain';

    /** A discrete point, entity, or structural unit. */
    public const NODE = 'node';

    /** An ordered or traversable course through structure. */
    public const PATH = 'path';

    /** A stable address or reference for an entity. */
    public const HANDLE = 'handle';

    /** A limit, edge, or condition separating scopes. */
    public const BOUNDARY = 'boundary';

    /** A relation of access, privilege, or permitted interaction. */
    public const ACCESS = 'access';

    /** An occurrence or change that can be recorded. */
    public const EVENT = 'event';

    /** A perceivable or transmissible indication. */
    public const SIGNAL = 'signal';

    /** A condition or configuration at a given point. */
    public const STATE = 'state';

    /** A recorded mark, history, or evidence of occurrence. */
    public const TRACE = 'trace';

    /** A contextualized temporal point or interval. */
    public const MOMENT = 'moment';

    /** A connection or association between entities. */
    public const LINK = 'link';

    /** A difference or transition between conditions or positions. */
    public const SHIFT = 'shift';

    /** Movement, progression, or continuity through a process. */
    public const FLOW = 'flow';

    /** An absence, null region, or meaningful lack. */
    public const VOID = 'void';

    /** A representation, abstraction, or explanatory structure. */
    public const MODEL = 'model';

    /** The self-reference or identity-bearing perspective. */
    public const SELF = 'self';

    /** A measure, quality, or assigned significance. */
    public const VALUE = 'value';

    /** An exposure to uncertainty, harm, or adverse possibility. */
    public const RISK = 'risk';

    /** Demand, utilization, or applied burden. */
    public const LOAD = 'load';

    /** Accumulated stress, resistance, or degradation under load. */
    public const STRAIN = 'strain';

    /** The act or result of resolving an open question or ambiguity. */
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
