<?php

namespace BlueFission\\System;

/**
 * Immutable outcome of a bounded process execution.
 *
 * Captured output is raw child-process data and must be treated as untrusted.
 */
final readonly class Result
{
    public const OUTCOME_EXITED = 'exited';
    public const OUTCOME_START_FAILED = 'start_failed';
    public const OUTCOME_TIMED_OUT = 'timed_out';
    public const OUTCOME_OUTPUT_LIMIT = 'output_limit';
    public const OUTCOME_TERMINATION_UNCONFIRMED = 'termination_unconfirmed';

    private const OUTCOMES = [
        self::OUTCOME_EXITED,
        self::OUTCOME_START_FAILED,
        self::OUTCOME_TIMED_OUT,
        self::OUTCOME_OUTPUT_LIMIT,
        self::OUTCOME_TERMINATION_UNCONFIRMED,
    ];

    /**
     * @param string $outcome The primary execution outcome.
     * @param int|null $exitCode The exact observed exit code, or null if unavailable.
     * @param string $stdout Captured stdout bytes.
     * @param string $stderr Captured stderr bytes.
     * @param bool $stdoutTruncated Whether additional stdout bytes were discarded.
     * @param bool $stderrTruncated Whether additional stderr bytes were discarded.
     * @param bool $terminationRequested Whether termination was requested.
     * @param bool $terminationConfirmed Whether the child was observed to stop.
     */
    public function __construct(
        public string $outcome,
        public ?int $exitCode,
        public string $stdout,
        public string $stderr,
        public bool $stdoutTruncated,
        public bool $stderrTruncated,
        public bool $terminationRequested,
        public bool $terminationConfirmed,
    ) {
        if (!in_array($outcome, self::OUTCOMES, true)) {
            throw new \\InvalidArgumentException('Unsupported process result outcome.');
        }

        if ($outcome === self::OUTCOME_START_FAILED) {
            if ($exitCode !== null || $terminationRequested || $terminationConfirmed) {
                throw new \\InvalidArgumentException('A failed start has no exit code or child termination state.');
            }
        }

        if ($outcome === self::OUTCOME_EXITED && !$terminationConfirmed) {
            throw new \\InvalidArgumentException('An exited outcome requires an observed stopped state.');
        }

        if (in_array($outcome, [self::OUTCOME_TIMED_OUT, self::OUTCOME_OUTPUT_LIMIT], true)
            && !$terminationRequested) {
            throw new \\InvalidArgumentException('Timeout and output-limit outcomes require a termination request.');
        }

        if ($outcome === self::OUTCOME_TERMINATION_UNCONFIRMED && $terminationConfirmed) {
            throw new \\InvalidArgumentException('An unconfirmed termination cannot be marked confirmed.');
        }
    }
}
