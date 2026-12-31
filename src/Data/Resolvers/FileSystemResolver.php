<?php

namespace BlueFission\Data\Resolvers;

use BlueFission\Prototypes\Contracts\Resolver;
use BlueFission\Prototypes\Resolution;
use BlueFission\Prototypes\ResolutionStatus;
use BlueFission\Prototypes\Statement;

/**
 * FileSystemResolver
 *
 * Resolves declared filesystem expectations against explicit Statement
 * observations. It does not perform filesystem I/O; the operation's observer
 * is responsible for gathering evidence from the relevant filesystem.
 */
final class FileSystemResolver implements Resolver
{
    public function resolve(mixed $subject, array $context = []): Resolution
    {
        if (!is_array($subject)) {
            return new Resolution(
                ResolutionStatus::INSUFFICIENT,
                null,
                [],
                null,
                ['Expected an operation evidence package.'],
                ['Filesystem resolution requires expectations and observations.'],
                [],
                ['resolver' => self::class]
            );
        }

        $expectations = array_values(array_filter(
            is_array($subject['expectations'] ?? null) ? $subject['expectations'] : [],
            static fn ($statement): bool => $statement instanceof Statement
        ));
        $observations = array_values(array_filter(
            is_array($subject['observations'] ?? null) ? $subject['observations'] : [],
            static fn ($statement): bool => $statement instanceof Statement
        ));

        if ($expectations === []) {
            return new Resolution(
                ResolutionStatus::INDETERMINATE,
                null,
                [],
                null,
                ['No filesystem expectations were supplied.'],
                ['There is no declared postcondition to resolve.'],
                $observations,
                ['resolver' => self::class]
            );
        }

        if ($observations === []) {
            return new Resolution(
                ResolutionStatus::INSUFFICIENT,
                null,
                [],
                null,
                ['No filesystem observations were supplied.'],
                ['Execution alone does not establish a filesystem postcondition.'],
                [],
                ['resolver' => self::class]
            );
        }

        $matched = [];
        $contradictions = [];
        $missing = false;

        foreach ($expectations as $expectation) {
            $candidates = array_values(array_filter(
                $observations,
                static fn (Statement $observation): bool =>
                    $observation->primary() === $expectation->primary()
                    && $observation->predicate() === $expectation->predicate()
                    && $observation->relator() === $expectation->relator()
            ));

            $match = null;
            foreach ($candidates as $candidate) {
                if ($candidate->focus() === $expectation->focus() && $candidate->referent() === $expectation->referent()) {
                    $match = $candidate;
                    break;
                }
            }

            if ($match !== null) {
                $matched[] = $match;
            } elseif ($candidates !== []) {
                $contradictions[] = [
                    'expected' => $expectation,
                    'observed' => $candidates,
                ];
            } else {
                $missing = true;
            }
        }

        if ($contradictions !== []) {
            return new Resolution(
                ResolutionStatus::CONTRADICTORY,
                false,
                $contradictions,
                null,
                ['One or more observations contradict the declared filesystem expectation.'],
                ['Observed filesystem state differs from the expected proposition.'],
                $observations,
                ['resolver' => self::class]
            );
        }

        if ($missing) {
            return new Resolution(
                ResolutionStatus::INSUFFICIENT,
                null,
                [],
                null,
                ['At least one expected filesystem proposition has no corresponding observation.'],
                ['Not every declared postcondition was observed.'],
                $matched,
                ['resolver' => self::class]
            );
        }

        return new Resolution(
            ResolutionStatus::RESOLVED,
            true,
            [],
            null,
            [],
            ['All declared filesystem expectations match explicit observations.'],
            $matched,
            ['resolver' => self::class]
        );
    }
}
