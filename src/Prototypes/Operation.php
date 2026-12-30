<?php

namespace BlueFission\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Contracts\Conditional;
use BlueFission\Prototypes\Contracts\Executor as ExecutorContract;
use BlueFission\Prototypes\Contracts\Resolver;
use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use Throwable;
use UnexpectedValueException;

/**
 * Coordinates one Macro execution and its optional observation/resolution.
 * Execution success is independent from the success or outcome of later stages.
 *
 * This coordinator is not a controller, scheduler, message broker, or policy
 * engine. Feedback is returned to its consumer; corrective action remains
 * explicit application or downstream policy.
 */
final class Operation extends Obj implements Conditional, \JsonSerializable
{
    use Proto;
    use HasConditions;

    public const READY = 'ready';
    public const BLOCKED = 'blocked';
    public const RUNNING = 'running';
    public const EXECUTED = 'executed';
    public const FAILED = 'failed';

    private string $status = self::READY;
    private mixed $result = null;
    private ?Throwable $failure = null;
    private ?string $failureStage = null;
    private array $executionArguments = [];
    private array $executionContext = [];
    private array $unmet = [];
    private array $expectations = [];
    private array $observations = [];
    private array $pendingObservations = [];
    private ?Resolution $resolution = null;
    private array $trace = [];
    private int $runCount = 0;
    private bool $processing = false;

    private mixed $executor = null;
    private ?\Closure $observer;

    public function __construct(
        private Macro $macro,
        callable|ExecutorContract|null $executor = null,
        ?callable $observer = null,
        private ?Resolver $resolver = null
    ) {
        parent::__construct();
        $this->prototypeBoot('operation');
        if ($executor !== null) {
            $this->executor($executor);
        }
        $this->observer = $observer === null ? null : \Closure::fromCallable($observer);
    }

    public function hasExecutor(): bool { return $this->executor !== null; }

    public function executor(callable|ExecutorContract|null $executor): static
    {
        $this->assertNotProcessing('replace the executor');
        $this->executor = $executor instanceof ExecutorContract
            ? $executor
            : ($executor === null ? null : \Closure::fromCallable($executor));
        return $this;
    }

    public function macro(): Macro { return $this->macro; }
    public function status(): string { return $this->status; }
    public function result(): mixed { return $this->result; }
    public function failure(): ?Throwable { return $this->failure; }
    public function resolution(): ?Resolution { return $this->resolution; }
    public function arguments(): array { return $this->executionArguments; }
    public function context(): array { return $this->executionContext; }
    public function unmet(): array { return $this->unmet; }
    public function expectations(): array { return $this->expectations; }
    public function observations(): array { return $this->observations; }
    public function trace(): array { return $this->trace; }

    public function observer(?callable $observer): static
    {
        $this->assertNotProcessing('replace the observer');
        $this->observer = $observer === null ? null : \Closure::fromCallable($observer);
        return $this;
    }

    public function resolver(?Resolver $resolver): static
    {
        $this->assertNotProcessing('replace the resolver');
        $this->resolver = $resolver;
        return $this;
    }

    public function addExpectation(Statement $statement): static
    {
        $this->assertNotProcessing('change expectations');
        $this->expectations[] = $statement;
        return $this;
    }

    /** Queue explicit evidence for the next permitted execution run. */
    public function addObservation(Statement $statement): static
    {
        $this->assertNotProcessing('queue an observation');
        $this->pendingObservations[] = $statement;
        return $this;
    }

    public function canExecute(array $arguments = [], array $context = []): bool
    {
        $effectiveArguments = array_replace($this->macro->arguments(), $arguments);
        return $this->conditionsMet($this->conditionScope($effectiveArguments, $context));
    }

    /**
     * Execute the Macro. Callable executors receive (Macro, arguments, context,
     * Operation); Executor-contract objects receive (Macro, arguments, context).
     */
    public function execute(array $arguments = [], array $context = []): mixed
    {
        if ($this->executor === null) {
            throw new LogicException('No executor is configured for this operation.');
        }
        $this->assertNotProcessing('execute recursively');

        $this->processing = true;
        try {
            $this->executionArguments = array_replace($this->macro->arguments(), $arguments);
            $this->executionContext = $context;
            $this->result = null;
            $this->failure = null;
            $this->failureStage = null;
            $this->resolution = null;
            $this->observations = [];
            $this->unmet = [];
            $this->runCount++;

            try {
                $this->unmet = $this->unmetConditions(
                    $this->conditionScope($this->executionArguments, $context)
                );
            } catch (Throwable $exception) {
                $this->failure = $exception;
                $this->status = self::FAILED;
                $this->recordFailure('qualification.failed', 'qualification', $exception);
                throw $exception;
            }

            if ($this->unmet !== []) {
                $this->status = self::BLOCKED;
                $this->record('execution.blocked', [
                    'run' => $this->runCount,
                    'unmet_conditions' => $this->unmet,
                ]);
                return null;
            }

            // Pending evidence is consumed only when a run is actually admitted.
            $this->observations = $this->pendingObservations;
            $this->pendingObservations = [];
            $this->status = self::RUNNING;
            $this->record('execution.started', ['run' => $this->runCount]);

            try {
                $this->result = $this->executor instanceof ExecutorContract
                    ? $this->executor->execute($this->macro, $this->executionArguments, $context)
                    : ($this->executor)($this->macro, $this->executionArguments, $context, $this);
                $this->status = self::EXECUTED;
                $this->record('execution.completed', [
                    'run' => $this->runCount,
                    'result_type' => get_debug_type($this->result),
                ]);
            } catch (Throwable $exception) {
                $this->failure = $exception;
                $this->status = self::FAILED;
                $this->recordFailure('execution.failed', 'execution', $exception);
                throw $exception;
            }

            if ($this->observer !== null) {
                try {
                    $this->performObservation();
                } catch (Throwable $exception) {
                    $this->failure = $exception;
                    $this->recordFailure('observation.failed', 'observation', $exception);
                    throw $exception;
                }
            }

            if ($this->resolver !== null) {
                try {
                    $this->performResolution();
                } catch (Throwable $exception) {
                    $this->failure = $exception;
                    $this->recordFailure('resolution.failed', 'resolution', $exception);
                    throw $exception;
                }
            }

            return $this->result;
        } finally {
            $this->processing = false;
        }
    }

    /** Re-run only the observation stage; the executor is never invoked here. */
    public function observe(): array
    {
        $this->assertNotProcessing('observe recursively');
        if ($this->status !== self::EXECUTED) {
            throw new LogicException('Observation requires a successfully executed operation.');
        }
        if ($this->observer === null) {
            throw new LogicException('No observer is configured for this operation.');
        }

        $this->processing = true;
        try {
            $this->performObservation();
            $this->clearFailureForStage('observation');
            return $this->observations;
        } catch (Throwable $exception) {
            $this->failure = $exception;
            $this->recordFailure('observation.failed', 'observation', $exception);
            throw $exception;
        } finally {
            $this->processing = false;
        }
    }

    /** Re-run only resolution against the currently retained evidence. */
    public function resolve(): ?Resolution
    {
        $this->assertNotProcessing('resolve recursively');
        if ($this->status !== self::EXECUTED) {
            throw new LogicException('Resolution requires a successfully executed operation.');
        }
        if ($this->resolver === null) {
            throw new LogicException('No resolver is configured for this operation.');
        }

        $this->processing = true;
        try {
            $this->resolution = null;
            $this->performResolution();
            $this->clearFailureForStage('resolution');
            return $this->resolution;
        } catch (Throwable $exception) {
            $this->failure = $exception;
            $this->recordFailure('resolution.failed', 'resolution', $exception);
            throw $exception;
        } finally {
            $this->processing = false;
        }
    }

    private function performObservation(): void
    {
        $this->record('observation.started', ['existing_count' => count($this->observations)]);
        $observed = ($this->observer)(
            $this->result,
            $this->executionArguments,
            $this->executionContext,
            $this
        );

        if ($observed === null) {
            $statements = [];
        } elseif ($observed instanceof Statement) {
            $statements = [$observed];
        } elseif (is_array($observed)) {
            $statements = $observed;
            foreach ($statements as $statement) {
                if (!$statement instanceof Statement) {
                    throw new UnexpectedValueException('Observer arrays may contain only Statement instances.');
                }
            }
        } else {
            throw new UnexpectedValueException('An observer must return a Statement, an array of Statements, or null.');
        }

        foreach ($statements as $statement) {
            $this->observations[] = $statement;
        }
        $this->record('observation.completed', ['added_count' => count($statements), 'total_count' => count($this->observations)]);
    }

    private function performResolution(): void
    {
        $this->record('resolution.started', ['observation_count' => count($this->observations)]);
        $this->resolution = $this->resolver->resolve([
            'macro' => $this->macro,
            'arguments' => $this->executionArguments,
            'result' => $this->result,
            'expectations' => $this->expectations,
            'observations' => $this->observations,
        ], $this->executionContext);
        $this->record('resolution.completed', ['resolution' => $this->resolution->snapshot()]);
    }

    private function assertNotProcessing(string $action): void
    {
        if ($this->processing) {
            throw new LogicException("Cannot {$action} while the operation lifecycle is processing.");
        }
    }

    private function conditionScope(array $arguments, array $context): array
    {
        return [
            'arguments' => $arguments,
            'context' => $context,
            'macro' => $this->macro,
            'operation' => $this,
        ];
    }

    private function clearFailureForStage(string $stage): void
    {
        if ($this->failureStage === $stage) {
            $this->failure = null;
            $this->failureStage = null;
        }
    }

    private function recordFailure(string $event, string $stage, Throwable $exception): void
    {
        $this->failureStage = $stage;
        $this->record($event, [
            'stage' => $stage,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }

    private function record(string $stage, array $details = []): void
    {
        $this->trace[] = [
            'stage' => $stage,
            'at' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
            'details' => $details,
        ];
    }

    public function snapshot(): array
    {
        return [
            'macro' => $this->macro->snapshot(),
            'status' => $this->status,
            'arguments' => $this->executionArguments,
            'context' => $this->executionContext,
            'conditions' => $this->conditions(),
            'unmet_conditions' => $this->unmet,
            'result' => $this->result,
            'failure' => $this->failure === null ? null : [
                'stage' => $this->failureStage,
                'type' => $this->failure::class,
                'message' => $this->failure->getMessage(),
            ],
            'expectations' => array_map(static fn (Statement $statement): array => $statement->snapshot(), $this->expectations),
            'observations' => array_map(static fn (Statement $statement): array => $statement->snapshot(), $this->observations),
            'resolution' => $this->resolution?->snapshot(),
            'trace' => $this->trace,
            'run_count' => $this->runCount,
        ];
    }

    public function jsonSerialize(): array { return $this->snapshot(); }
}
