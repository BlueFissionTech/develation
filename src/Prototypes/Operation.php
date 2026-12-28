<?php

namespace BlueFission\Prototypes;

use BlueFission\Prototypes\Contracts\Resolver;
use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use Throwable;

/**
 * Operation
 *
 * Executes a declared Macro and optionally observes its outcome and resolves
 * the resulting evidence. Execution is independent of observation and
 * resolution: an operation can finish successfully without either later stage.
 *
 * The observer is deliberately a callable supplied by the consumer rather
 * than a universal Observer contract. The Resolver is the existing pluggable
 * resolution contract.
 */
final class Operation implements \JsonSerializable
{
    public const READY = 'ready';
    public const RUNNING = 'running';
    public const EXECUTED = 'executed';
    public const FAILED = 'failed';

    private string $status = self::READY;
    private mixed $result = null;
    private ?Throwable $failure = null;
    private array $expectations = [];
    private array $observations = [];
    private array $pendingObservations = [];
    private ?Resolution $resolution = null;
    private array $trace = [];
    private int $runCount = 0;

    private \Closure $executor;
    private ?\Closure $observer;

    public function __construct(
        private Macro $macro,
        callable $executor,
        ?callable $observer = null,
        private ?Resolver $resolver = null
    ) {
        $this->executor = \Closure::fromCallable($executor);
        $this->observer = $observer === null ? null : \Closure::fromCallable($observer);
    }

    public function macro(): Macro
    {
        return $this->macro;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function result(): mixed
    {
        return $this->result;
    }

    public function failure(): ?Throwable
    {
        return $this->failure;
    }

    public function resolution(): ?Resolution
    {
        return $this->resolution;
    }

    public function expectations(): array
    {
        return $this->expectations;
    }

    public function observations(): array
    {
        return $this->observations;
    }

    public function trace(): array
    {
        return $this->trace;
    }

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
     * Execute once per call. Optional observation and resolution follow
     * execution, but neither is required for a successful terminal state.
     */
    public function execute(array $context = []): mixed
    {
        if ($this->status === self::RUNNING) {
            throw new LogicException('An operation cannot execute recursively while already running.');
        }

        $this->status = self::RUNNING;
        $this->result = null;
        $this->failure = null;
        $this->resolution = null;
        $this->observations = $this->pendingObservations;
        $this->pendingObservations = [];
        $this->runCount++;

        $this->record('execution.started', ['run' => $this->runCount]);

        try {
            $this->result = ($this->executor)($this->macro, $context, $this);
            $this->status = self::EXECUTED;
            $this->record('execution.completed', ['result_type' => get_debug_type($this->result)]);

            if ($this->observer !== null) {
                $observed = ($this->observer)($this->result, $context, $this);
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

    public function jsonSerialize(): array
    {
        return $this->snapshot();
    }
}
