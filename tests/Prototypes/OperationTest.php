<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Func;
use BlueFission\Prototypes\Contracts\Executor;
use BlueFission\Prototypes\Contracts\Resolver;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Resolution;
use BlueFission\Prototypes\ResolutionStatus;
use BlueFission\Prototypes\Statement;
use PHPUnit\Framework\TestCase;

final class OperationTest extends TestCase
{
    public function testCrudMacroDeclaresIntentWithoutExecutingIt(): void
    {
        $macro = Macro::crud('create', 'files/report.txt', ['contents' => 'report']);

        $this->assertSame('crud.create', $macro->name());
        $this->assertSame([[
            'action' => 'create',
            'resource' => 'files/report.txt',
        ]], $macro->operations());
        $this->assertSame(['contents' => 'report'], $macro->parameters());
    }

    public function testOperationCanFinishWithoutObservationOrResolution(): void
    {
        $macro = Macro::crud('read', 'files/report.txt');
        $operation = new Operation(
            $macro,
            static fn (Macro $macro, array $arguments, array $context): string => 'contents'
        );

        $this->assertSame('contents', $operation->execute());
        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertSame([], $operation->observations());
        $this->assertNull($operation->resolution());
        $this->assertSame('execution.completed', $operation->trace()[1]['stage']);
    }

    public function testOperationCanObserveAndResolveAgainstExpectations(): void
    {
        $expectation = new Statement([
            'subject' => 'files/report.txt',
            'predicate' => 'is',
            'object' => 'present',
            'modality' => 'expectation',
        ]);

        $resolver = new class implements Resolver {
            public mixed $subject = null;
            public array $context = [];

            public function resolve(mixed $subject, array $context = []): Resolution
            {
                $this->subject = $subject;
                $this->context = $context;

                return new Resolution(
                    ResolutionStatus::RESOLVED,
                    true,
                    [],
                    0.95,
                    [],
                    ['Observed file content was returned.'],
                    $subject['observations']
                );
            }
        };

        $operation = new Operation(
            Macro::crud('read', 'files/report.txt'),
            static fn (): string => 'contents',
            static fn (string $result): Statement => new Statement([
                'subject' => 'files/report.txt',
                'predicate' => 'observed',
                'object' => ['contents' => $result],
                'modality' => 'assertion',
            ]),
            $resolver
        );

        $operation->addExpectation($expectation);
        $this->assertSame('contents', $operation->execute([], ['actor' => 'test']));

        $this->assertCount(1, $operation->observations());
        $this->assertSame($expectation, $operation->expectations()[0]);
        $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolution()?->status());
        $this->assertSame(0.95, $operation->resolution()?->confidence());
        $this->assertSame(['actor' => 'test'], $resolver->context);
        $this->assertSame($operation->observations(), $resolver->subject['observations']);
    }

    public function testExecutionFailureIsRecordedAndRethrown(): void
    {
        $operation = new Operation(
            Macro::crud('delete', 'files/report.txt'),
            static function (): never {
                throw new \RuntimeException('delete failed');
            }
        );

        try {
            $operation->execute();
            $this->fail('Expected operation execution to throw.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('delete failed', $exception->getMessage());
        }

        $this->assertSame(Operation::FAILED, $operation->status());
        $this->assertInstanceOf(\RuntimeException::class, $operation->failure());
        $this->assertSame('execution.failed', $operation->trace()[1]['stage']);
    }

    public function testObservationFailureDoesNotRewriteSuccessfulExecutionAsFailure(): void
    {
        $operation = new Operation(
            Macro::crud('read', 'files/report.txt'),
            static fn (): string => 'contents',
            static function (): never {
                throw new \RuntimeException('inspection unavailable');
            }
        );

        try {
            $operation->execute();
            $this->fail('Expected observation to throw.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('inspection unavailable', $exception->getMessage());
        }

        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertInstanceOf(\RuntimeException::class, $operation->failure());
        $this->assertSame('observation.failed', $operation->trace()[3]['stage']);
    }

    public function testOperationArgumentsArePerRunAndSeparateFromContext(): void
    {
        $macro = (new Macro('write', ['encoding' => 'utf-8']))
            ->subject('report.txt')
            ->predicate('write')
            ->object('default');

        $operation = new Operation(
            $macro,
            static fn (Macro $macro, array $arguments, array $context): array => [
                'arguments' => $arguments,
                'context' => $context,
                'subject' => $macro->subject(),
                'object' => $macro->object(),
            ]
        );

        $result = $operation->execute(
            ['contents' => 'run value'],
            ['actor' => 'operator']
        );

        $this->assertSame([
            'encoding' => 'utf-8',
            'contents' => 'run value',
        ], $result['arguments']);
        $this->assertSame(['actor' => 'operator'], $result['context']);
        $this->assertSame('report.txt', $result['subject']);
        $this->assertSame('default', $result['object']);
        $this->assertSame(['encoding' => 'utf-8', 'contents' => 'run value'], $operation->arguments());

        $second = $operation->execute([], ['actor' => 'second']);
        $this->assertSame(['encoding' => 'utf-8'], $second['arguments']);
        $this->assertSame(['actor' => 'second'], $second['context']);
    }

    public function testUnmetConditionsBlockExecutionAndRemainInspectable(): void
    {
        $called = false;
        $operation = new Operation(
            new Macro('requires-payload'),
            static function () use (&$called): string {
                $called = true;
                return 'executed';
            }
        );

        $operation->addCondition([
            'name' => 'payload-required',
            'path' => 'arguments.payload',
            'operator' => 'truthy',
        ]);
        $operation->addCondition([
            'name' => 'actor-required',
            'path' => 'context.actor',
            'expected' => 'test',
            'operator' => 'equals',
        ]);

        $this->assertNull($operation->execute([], ['actor' => 'test']));
        $this->assertSame(Operation::BLOCKED, $operation->status());
        $this->assertFalse($called);
        $this->assertCount(1, $operation->unmet());
        $this->assertSame('payload-required', $operation->unmet()[0]['name']);

        $this->assertSame('executed', $operation->execute(['payload' => 'present'], ['actor' => 'test']));
        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertTrue($called);
        $this->assertSame([], $operation->unmet());
    }

    public function testMacroSemanticTermsRetainLiveObjectIdentity(): void
    {
        $subject = new \stdClass();
        $object = new \stdClass();
        $indirect = new \stdClass();

        $macro = (new Macro('semantic-interaction'))
            ->subject($subject)
            ->predicate('transfers')
            ->relator('through')
            ->object($object)
            ->indirectObject($indirect)
            ->modality('operation');

        $this->assertSame($subject, $macro->subject());
        $this->assertSame($object, $macro->object());
        $this->assertSame($indirect, $macro->indirectObject());
        $this->assertSame('transfers', $macro->predicate());
        $this->assertSame('through', $macro->relator());
        $this->assertSame('operation', $macro->modality());
    }

    public function testCrudMacroRejectsAnEmptyResource(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Macro::crud('delete', ' ');
    }

    public function testCrudMacroRejectsUnsupportedActionsAndEmptyResources(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Macro::crud('execute', 'files/report.txt');
    }

    public function testOperationAcceptsBlueFissionFuncAsCallableExecutor(): void
    {
        $executor = new Func(static fn (Macro $macro, array $arguments): string => $macro->name());
        $operation = new Operation(new Macro('func-backed'), $executor);

        $this->assertSame('func-backed', $operation->execute());
        $this->assertSame(Operation::EXECUTED, $operation->status());
    }

    public function testOperationAcceptsTheOptionalExecutorContract(): void
    {
        $executor = new class implements Executor {
            public function execute(
                Macro $macro,
                array $arguments = [],
                array $context = []
            ): mixed {
                return [$macro->name(), $arguments, $context];
            }
        };

        $operation = new Operation(new Macro('contract-backed'), $executor);
        $this->assertSame(
            ['contract-backed', ['value' => 1], ['actor' => 'test']],
            $operation->execute(['value' => 1], ['actor' => 'test'])
        );
    }

    public function testOperationMayBeDeclaredBeforeAnExecutorIsConfigured(): void
    {
        $operation = new Operation(new Macro('deferred-execution'));

        $this->assertFalse($operation->hasExecutor());
        $this->expectException(\LogicException::class);
        $operation->execute();
    }

    public function testOperationCanReceiveAnExecutorAfterConstruction(): void
    {
        $operation = new Operation(new Macro('late-bound'));
        $operation->executor(static fn (): string => 'ready');

        $this->assertTrue($operation->hasExecutor());
        $this->assertSame('ready', $operation->execute());
    }

    public function testExecutorContractWorksWithAnIndependentArrayBackedImplementation(): void
    {
        $executor = new class implements Executor {
            private array $records = [];

            public function execute(
                Macro $macro,
                array $arguments = [],
                array $context = []
            ): mixed {
                $action = $macro->predicate();
                $resource = $macro->subject();
                $payload = $arguments['contents']
                    ?? $arguments['data']
                    ?? $macro->object();

                return match ($action) {
                    'create' => $this->create($resource, $payload),
                    'read' => $this->records[$resource] ?? null,
                    'update' => $this->update($resource, $payload),
                    'delete' => $this->delete($resource),
                    default => throw new \InvalidArgumentException('Unsupported array action.'),
                };
            }

            private function create(string $resource, mixed $payload): array
            {
                if (array_key_exists($resource, $this->records)) {
                    throw new \RuntimeException('Resource already exists.');
                }
                $this->records[$resource] = $payload;
                return ['created' => true, 'resource' => $resource];
            }

            private function update(string $resource, mixed $payload): array
            {
                if (!array_key_exists($resource, $this->records)) {
                    throw new \RuntimeException('Resource does not exist.');
                }
                $this->records[$resource] = $payload;
                return ['updated' => true, 'resource' => $resource];
            }

            private function delete(string $resource): array
            {
                if (!array_key_exists($resource, $this->records)) {
                    throw new \RuntimeException('Resource does not exist.');
                }
                unset($this->records[$resource]);
                return ['deleted' => true, 'resource' => $resource];
            }
        };

        $create = new Operation(Macro::crud('create', 'record-1'), $executor);
        $this->assertSame(
            ['created' => true, 'resource' => 'record-1'],
            $create->execute(['contents' => ['value' => 1]])
        );

        $read = new Operation(Macro::crud('read', 'record-1'), $executor);
        $this->assertSame(['value' => 1], $read->execute());

        $update = new Operation(Macro::crud('update', 'record-1'), $executor);
        $this->assertSame(
            ['updated' => true, 'resource' => 'record-1'],
            $update->execute(['contents' => ['value' => 2]])
        );

        $readUpdated = new Operation(Macro::crud('read', 'record-1'), $executor);
        $this->assertSame(['value' => 2], $readUpdated->execute());

        $delete = new Operation(Macro::crud('delete', 'record-1'), $executor);
        $this->assertSame(
            ['deleted' => true, 'resource' => 'record-1'],
            $delete->execute()
        );

        $readMissing = new Operation(Macro::crud('read', 'record-1'), $executor);
        $this->assertNull($readMissing->execute());
    }

    public function testObserverCanBeRetriedWithoutReexecutingTheMacro(): void
    {
        $executions = 0;
        $observations = 0;
        $operation = new Operation(
            new Macro('retry-observation'),
            static function () use (&$executions): string {
                $executions++;
                return 'done';
            },
            static function () use (&$observations): Statement {
                $observations++;
                if ($observations === 1) {
                    throw new \RuntimeException('temporarily unavailable');
                }
                return new Statement(['subject' => 'job', 'predicate' => 'is', 'object' => 'done']);
            }
        );

        try {
            $operation->execute();
            $this->fail('Expected the first observation to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('temporarily unavailable', $exception->getMessage());
        }

        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertSame(1, $executions);
        $this->assertSame([], $operation->observations());
        $this->assertCount(1, $operation->observe());
        $this->assertSame(1, $executions);
        $this->assertSame(2, $observations);
        $this->assertSame('observation.completed', $operation->trace()[5]['stage']);
    }

    public function testResolverCanBeRetriedWithoutReexecution(): void
    {
        $executions = 0;
        $resolver = new class implements Resolver {
            public int $calls = 0;
            public function resolve(mixed $subject, array $context = []): Resolution
            {
                $this->calls++;
                if ($this->calls === 1) {
                    throw new \RuntimeException('resolver unavailable');
                }
                return new Resolution(ResolutionStatus::RESOLVED, true);
            }
        };
        $operation = new Operation(
            new Macro('retry-resolution'),
            static function () use (&$executions): string {
                $executions++;
                return 'done';
            },
            null,
            $resolver
        );

        try {
            $operation->execute();
            $this->fail('Expected the first resolution to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('resolver unavailable', $exception->getMessage());
        }

        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertSame(1, $executions);
        $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolve()?->status());
        $this->assertSame(1, $executions);
        $this->assertSame(2, $resolver->calls);
        $this->assertNull($operation->failure());
    }

    public function testBlockedRunDoesNotConsumeQueuedObservations(): void
    {
        $operation = new Operation(new Macro('queued-evidence'), static fn (): string => 'done');
        $operation->addCondition([
            'name' => 'must-be-enabled',
            'path' => 'arguments.enabled',
            'expected' => true,
            'operator' => 'equals',
        ]);
        $statement = new Statement(['subject' => 'job', 'predicate' => 'is', 'object' => 'ready']);
        $operation->addObservation($statement);

        $this->assertNull($operation->execute());
        $this->assertSame([], $operation->observations());
        $this->assertSame('done', $operation->execute(['enabled' => true]));
        $this->assertSame($statement, $operation->observations()[0]);
    }

    public function testObserverRejectsMalformedEvidenceInsteadOfSilentlyDiscardingIt(): void
    {
        $operation = new Operation(
            new Macro('invalid-observation'),
            static fn (): string => 'done',
            static fn (): array => [new \stdClass()]
        );

        try {
            $operation->execute();
            $this->fail('Expected invalid observer output to throw.');
        } catch (\UnexpectedValueException) {
            $this->assertSame(Operation::EXECUTED, $operation->status());
            $this->assertSame('observation.failed', $operation->trace()[3]['stage']);
        }
    }

    public function testOperationRejectsRecursiveExecutionDuringExecutorCallback(): void
    {
        $operation = null;
        $operation = new Operation(
            new Macro('recursive'),
            static function () use (&$operation): string {
                $operation->execute();
                return 'unreachable';
            }
        );

        $this->expectException(\LogicException::class);
        try {
            $operation->execute();
        } finally {
            $this->assertSame(Operation::FAILED, $operation->status());
        }
    }

    public function testConditionEvaluationFailureIsRecordedBeforeExecution(): void
    {
        $called = false;
        $operation = new Operation(
            new Macro('qualification-failure'),
            static function () use (&$called): string {
                $called = true;
                return 'done';
            }
        );
        $operation->addCondition(static function (): never {
            throw new \RuntimeException('condition unavailable');
        });

        try {
            $operation->execute();
            $this->fail('Expected condition evaluation to throw.');
        } catch (\RuntimeException) {
            $this->assertFalse($called);
            $this->assertSame(Operation::FAILED, $operation->status());
            $this->assertSame('qualification.failed', $operation->trace()[0]['stage']);
            $this->assertSame(1, $operation->snapshot()['run_count']);
        }
    }

    public function testSuccessfulDifferentStageRetryDoesNotClearUnresolvedFailure(): void
    {
        $resolver = new class implements Resolver {
            public function resolve(mixed $subject, array $context = []): Resolution
            {
                return new Resolution(ResolutionStatus::INDETERMINATE);
            }
        };
        $operation = new Operation(
            new Macro('stage-specific-failure'),
            static fn (): string => 'done',
            static function (): never {
                throw new \RuntimeException('observer remains unavailable');
            },
            $resolver
        );

        try {
            $operation->execute();
            $this->fail('Expected observation to fail.');
        } catch (\RuntimeException) {
            // Execution remains complete; resolution can still be attempted.
        }

        $this->assertSame(ResolutionStatus::INDETERMINATE, $operation->resolve()?->status());
        $this->assertInstanceOf(\RuntimeException::class, $operation->failure());
        $this->assertSame('observation', $operation->snapshot()['failure']['stage']);
    }


    public function testCanExecutePreviewsConditionsWithoutStartingARun(): void
    {
        $operation = new Operation(
            new Macro('conditional-preview'),
            static fn (): string => 'done'
        );
        $operation->addCondition([
            'name' => 'payload-required',
            'path' => 'arguments.payload',
            'operator' => 'truthy',
        ]);
        $operation->addCondition([
            'name' => 'actor-required',
            'path' => 'context.actor',
            'operator' => 'truthy',
        ]);

        $this->assertFalse($operation->canExecute([], ['actor' => 'operator-42']));
        $this->assertTrue($operation->canExecute(
            ['payload' => 'present'],
            ['actor' => 'operator-42']
        ));
        $this->assertSame(Operation::READY, $operation->status());
        $this->assertSame(0, $operation->snapshot()['run_count']);
        $this->assertSame([], $operation->trace());
    }

}
