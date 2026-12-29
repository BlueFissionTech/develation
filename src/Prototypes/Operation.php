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

/**
 * Operation binds a declarative Macro to one execution's arguments and context.
 * It qualifies execution, delegates domain work, and may subsequently observe
 * and resolve evidence. These stages remain independently optional.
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
    private array $executionArguments = [];
    private array $unmet = [];
    private array $expectations = [];
    private array $observations = [];
    private array $pendingObservations = [];
    private ?Resolution $resolution = null;
    private array $trace = [];
    private int $runCount = 0;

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

    /** Whether an execution strategy has been supplied. */
    public function hasExecutor(): bool { return $this->executor !== null; }

    /** Configure or replace the optional execution strategy. */
    public function executor(callable|ExecutorContract|null $executor): static
    {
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
    public function unmet(): array { return $this->unmet; }
    public function expectations(): array { return $this->expectations; }
    public function observations(): array { return $this->observations; }
    public function trace(): array { return $this->trace; }

    public function resolver(?Resolver $resolver): static
    {
        $this->resolver = $resolver;
        return $this;
    }

    public function addExpectation(Statement $statement): static
    {
        $this->expectations[] = $statement;
        return $this;
    }

    public function addObservation(Statement $statement): static
    {
        $this->pendingObservations[] = $statement;
        return $this;
    }

    /**
     * Determine qualification without invoking the executor. Arguments and
     * ambient context occupy separate namespaces for condition expressions.
     */
    public function canExecute(array $arguments = [], array $context = []): bool
    {
        $effectiveArguments = array_replace($this->macro->arguments(), $arguments);
        $scope = $this->conditionScope($effectiveArguments, $context);
        return $this->conditionsMet($scope);
    }

    /**
     * Execute with per-run arguments and independent ambient context.
     *
     * Executor signature: (Macro $macro, array $arguments, array $context, Operation $operation)
     * Observer signature: (mixed $result, array $arguments, array $context, Operation $operation)
     */
    public function execute(array $arguments = [], array $context = []): mixed
    {
        if ($this->executor === null) {
            throw new LogicException('No executor is configured for this operation.');
        }
        if ($this->status === self::RUNNING) {
            throw new LogicException('An operation cannot execute recursively while already running.');
        }

        $this->executionArguments = array_replace($this->macro->arguments(), $arguments);
        $scope = $this->conditionScope($this->executionArguments, $context);
        $this->unmet = $this->unmetConditions($scope);
        $this->result = null;
        $this->failure = null;
        $this->resolution = null;
        $this->observations = $this->pendingObservations;
        $this->pendingObservations = [];
        $this->runCount++;

        if ($this->unmet !== []) {
            $this->status = self::BLOCKED;
            $this->record('execution.blocked', [
                'run' => $this->runCount,
                'unmet_conditions' => $this->unmet,
            ]);
            return null;
        }

        $this->status = self::RUNNING;
        $this->record('execution.started', ['run' => $this->runCount]);

        try {
            $this->result = $this->executor instanceof ExecutorContract
                ? $this->executor->execute($this->macro, $this->executionArguments, $context, $this)
                : ($this->executor)($this->macro, $this->executionArguments, $context, $this);
            $this->status = self::EXECUTED;
            $this->record('execution.completed', ['result_type' => get_debug_type($this->result)]);

            if ($this->observer !== null) {
                $observed = ($this->observer)(
                    $this->result,
                    $this->executionArguments,
                    $context,
                    $this
                );
                foreach ($observed instanceof Statement ? [$observed] : (is_array($observed) ? $observed : []) as $statement) {
                    if ($statement instanceof Statement) {
                        $this->observations[] = $statement;
                    }
                }
                $this->record('observation.completed', ['count' => count($this->observations)]);
            }

            if ($this->resolver !== null) {
                $this->resolution = $this->resolver->resolve([
                    'macro' => $this->macro,
                    'arguments' => $this->executionArguments,
                    'result' => $this->result,
                    'expectations' => $this->expectations,
                    'observations' => $this->observations,
                ], $context);
                $this->record('resolution.completed', ['resolution' => $this->resolution->snapshot()]);
            }

            return $this->result;
        } catch (Throwable $exception) {
            $this->failure = $exception;
            if ($this->status === self::RUNNING) {
                $this->status = self::FAILED;
            }
            $stage = $this->status === self::EXECUTED ? 'post-execution' : 'execution';
            $this->record($stage . '.failed', [
                'stage' => $stage,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            throw $exception;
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
            'conditions' => $this->conditions(),
            'unmet_conditions' => $this->unmet,
            'result' => $this->result,
            'failure' => $this->failure === null ? null : [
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
