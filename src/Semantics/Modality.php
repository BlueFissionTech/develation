<?php

namespace BlueFission\Semantics;

/** Operational modality vocabulary; intentionally contains no parser aliases. */
final class Modality
{
    public const ASSERTED = 'asserted';
    public const POSSIBLE = 'possible';
    public const NECESSARY = 'necessary';
    public const REQUIRED = 'required';
    public const PERMITTED = 'permitted';
    public const PROHIBITED = 'prohibited';
    public const INTENDED = 'intended';
    public const DESIRED = 'desired';
    public const EXPECTED = 'expected';
    public const CONTINGENT = 'contingent';

    public static function all(): array
    {
        return [self::ASSERTED, self::POSSIBLE, self::NECESSARY, self::REQUIRED,
            self::PERMITTED, self::PROHIBITED, self::INTENDED, self::DESIRED,
            self::EXPECTED, self::CONTINGENT];
    }

    public static function isKnown(string $token): bool
    {
        return in_array($token, self::all(), true);
    }

    public static function isObligatory(string $token): bool
    {
        return in_array($token, [self::NECESSARY, self::REQUIRED], true);
    }

    public static function isPermissive(string $token): bool
    {
        return $token === self::PERMITTED;
    }

    public static function isProhibitive(string $token): bool
    {
        return $token === self::PROHIBITED;
    }

    public static function isEpistemic(string $token): bool
    {
        return in_array($token, [self::ASSERTED, self::POSSIBLE, self::EXPECTED, self::CONTINGENT], true);
    }

    public static function isIntentional(string $token): bool
    {
        return in_array($token, [self::INTENDED, self::DESIRED], true);
    }
}
