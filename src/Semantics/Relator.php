<?php

namespace BlueFission\Semantics;

/** Relationship orientation vocabulary, separate from containment semantics. */
final class Relator
{
    public const IN = 'in';
    public const WITHIN = 'within';
    public const FROM = 'from';
    public const TO = 'to';
    public const THROUGH = 'through';
    public const ACROSS = 'across';
    public const BETWEEN = 'between';
    public const AMONG = 'among';
    public const BEFORE = 'before';
    public const AFTER = 'after';
    public const DURING = 'during';
    public const BY = 'by';
    public const WITH = 'with';
    public const UNDER = 'under';
    public const OVER = 'over';
    public const AGAINST = 'against';
    public const TOWARD = 'toward';
    public const ON = 'on';

    public static function all(): array
    {
        return [self::IN, self::WITHIN, self::FROM, self::TO, self::THROUGH,
            self::ACROSS, self::BETWEEN, self::AMONG, self::BEFORE, self::AFTER,
            self::DURING, self::BY, self::WITH, self::UNDER, self::OVER,
            self::AGAINST, self::TOWARD, self::ON];
    }

    public static function isKnown(string $token): bool
    {
        return in_array($token, self::all(), true);
    }

    public static function isContainment(string $token): bool
    {
        return in_array($token, [self::IN, self::WITHIN, self::AMONG], true);
    }

    public static function isTemporal(string $token): bool
    {
        return in_array($token, [self::BEFORE, self::AFTER, self::DURING], true);
    }

    public static function isDirectional(string $token): bool
    {
        return in_array($token, [self::FROM, self::TO, self::THROUGH, self::ACROSS, self::TOWARD], true);
    }

    public static function isAttachment(string $token): bool
    {
        return in_array($token, [self::ON, self::WITH, self::BY], true);
    }
}
