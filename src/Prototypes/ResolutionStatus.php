<?php

namespace BlueFission\Prototypes;

final class ResolutionStatus
{
    public const RESOLVED = 'resolved';
    public const AMBIGUOUS = 'ambiguous';
    public const CONTRADICTORY = 'contradictory';
    public const INSUFFICIENT = 'insufficient';
    public const INDETERMINATE = 'indeterminate';

    public static function all(): array
    {
        return [self::RESOLVED, self::AMBIGUOUS, self::CONTRADICTORY, self::INSUFFICIENT, self::INDETERMINATE];
    }
}
