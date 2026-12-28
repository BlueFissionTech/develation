<?php

namespace BlueFission\Tests\Prototypes;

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
            static fn (Macro $macro, array $context): string => 'contents'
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
        $this->assertSame('contents', $operation->execute(['actor' => 'test']));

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
                throw new \\RuntimeException('inspection unavailable');
            }
        );

        try {
            $operation->execute();
            $this->fail('Expected observation to throw.');
        } catch (\\RuntimeException $exception) {
            $this->assertSame('inspection unavailable', $exception->getMessage());
        }

        $this->assertSame(Operation::EXECUTED, $operation->status());
        $this->assertInstanceOf(\\RuntimeException::class, $operation->failure());
        $this->assertSame('post-execution.failed', $operation->trace()[2]['stage']);
    }

    public function testCrudMacroRejectsAnEmptyResource(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        Macro::crud('delete', ' ');
    }

    public function testCrudMacroRejectsUnsupportedActionsAndEmptyResources(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Macro::crud('execute', 'files/report.txt');
    }
}
