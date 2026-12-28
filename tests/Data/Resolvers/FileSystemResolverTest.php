<?php

namespace BlueFission\Tests\Data\Resolvers;

use BlueFission\Data\Resolvers\FileSystemResolver;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\ResolutionStatus;
use BlueFission\Prototypes\Statement;
use PHPUnit\Framework\TestCase;

final class FileSystemResolverTest extends TestCase
{
    public function testCrudCreateOperationResolvesOnlyAfterObservedFilePresence(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bf-operation-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . DIRECTORY_SEPARATOR . 'report.txt';

        try {
            $operation = new Operation(
                Macro::crud('create', $path, ['contents' => 'report']),
                static function (Macro $macro): bool {
                    $descriptor = $macro->operations()[0];
                    return file_put_contents($descriptor['resource'], $macro->parameters()['contents']) !== false;
                },
                static function () use ($path): Statement {
                    return new Statement([
                        'subject' => $path,
                        'predicate' => 'is',
                        'object' => is_file($path),
                        'modality' => 'assertion',
                    ]);
                },
                new FileSystemResolver()
            );

            $operation->addExpectation(new Statement([
                'subject' => $path,
                'predicate' => 'is',
                'object' => true,
                'modality' => 'expectation',
            ]));

            $this->assertTrue($operation->execute());
            $this->assertSame(Operation::EXECUTED, $operation->status());
            $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolution()?->status());
            $this->assertNull($operation->resolution()?->confidence());
            $this->assertSame('report', file_get_contents($path));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    public function testCrudReadResolvesAgainstObservedContents(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bf-operation-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . DIRECTORY_SEPARATOR . 'report.txt';
        file_put_contents($path, 'report');

        try {
            $operation = new Operation(
                Macro::crud('read', $path),
                static fn (Macro $macro): string|false => file_get_contents($macro->operations()[0]['resource']),
                static function (string|false $result) use ($path): Statement {
                    return new Statement([
                        'subject' => $path,
                        'predicate' => 'contents',
                        'object' => $result,
                        'modality' => 'assertion',
                    ]);
                },
                new FileSystemResolver()
            );
            $operation->addExpectation(new Statement([
                'subject' => $path,
                'predicate' => 'contents',
                'object' => 'report',
                'modality' => 'expectation',
            ]));

            $this->assertSame('report', $operation->execute());
            $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolution()?->status());
        } finally {
            if (is_file($path)) unlink($path);
            if (is_dir($directory)) rmdir($directory);
        }
    }

    public function testCrudUpdateResolvesAgainstObservedReplacementContents(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bf-operation-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . DIRECTORY_SEPARATOR . 'report.txt';
        file_put_contents($path, 'old');

        try {
            $operation = new Operation(
                Macro::crud('update', $path, ['contents' => 'updated']),
                static fn (Macro $macro): bool => file_put_contents(
                    $macro->operations()[0]['resource'],
                    $macro->parameters()['contents']
                ) !== false,
                static function () use ($path): Statement {
                    return new Statement([
                        'subject' => $path,
                        'predicate' => 'contents',
                        'object' => file_get_contents($path),
                        'modality' => 'assertion',
                    ]);
                },
                new FileSystemResolver()
            );
            $operation->addExpectation(new Statement([
                'subject' => $path,
                'predicate' => 'contents',
                'object' => 'updated',
                'modality' => 'expectation',
            ]));

            $this->assertTrue($operation->execute());
            $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolution()?->status());
        } finally {
            if (is_file($path)) unlink($path);
            if (is_dir($directory)) rmdir($directory);
        }
    }

    public function testCrudDeleteResolvesOnlyAfterReadableParentConfirmsAbsence(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bf-operation-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . DIRECTORY_SEPARATOR . 'report.txt';
        file_put_contents($path, 'report');

        try {
            $operation = new Operation(
                Macro::crud('delete', $path),
                static fn (Macro $macro): bool => unlink($macro->operations()[0]['resource']),
                static function () use ($path, $directory): Statement {
                    $confirmedAbsent = is_dir($directory)
                        && is_readable($directory)
                        && !file_exists($path);

                    return new Statement([
                        'subject' => $path,
                        'predicate' => 'exists',
                        'object' => !$confirmedAbsent,
                        'modality' => 'assertion',
                    ]);
                },
                new FileSystemResolver()
            );
            $operation->addExpectation(new Statement([
                'subject' => $path,
                'predicate' => 'exists',
                'object' => false,
                'modality' => 'expectation',
            ]));

            $this->assertTrue($operation->execute());
            $this->assertSame(ResolutionStatus::RESOLVED, $operation->resolution()?->status());
        } finally {
            if (is_file($path)) unlink($path);
            if (is_dir($directory)) rmdir($directory);
        }
    }

    public function testExecutionWithoutObservationIsInsufficientNotResolved(): void
    {
        $resolver = new FileSystemResolver();
        $resolution = $resolver->resolve([
            'expectations' => [new Statement([
                'subject' => '/tmp/report.txt',
                'predicate' => 'is',
                'object' => true,
                'modality' => 'expectation',
            ])],
            'observations' => [],
        ]);

        $this->assertSame(ResolutionStatus::INSUFFICIENT, $resolution->status());
        $this->assertNull($resolution->confidence());
        $this->assertSame([], $resolution->evidence());
    }

    public function testContradictoryObservationDoesNotResolveExpectation(): void
    {
        $path = '/tmp/report.txt';
        $resolution = (new FileSystemResolver())->resolve([
            'expectations' => [new Statement([
                'subject' => $path,
                'predicate' => 'is',
                'object' => true,
                'modality' => 'expectation',
            ])],
            'observations' => [new Statement([
                'subject' => $path,
                'predicate' => 'is',
                'object' => false,
                'modality' => 'assertion',
            ])],
        ]);

        $this->assertSame(ResolutionStatus::CONTRADICTORY, $resolution->status());
        $this->assertFalse($resolution->value());
        $this->assertCount(1, $resolution->evidence());
    }

    public function testNoExpectationRemainsIndeterminate(): void
    {
        $resolution = (new FileSystemResolver())->resolve([
            'expectations' => [],
            'observations' => [new Statement([
                'subject' => '/tmp/report.txt',
                'predicate' => 'is',
                'object' => true,
                'modality' => 'assertion',
            ])],
        ]);

        $this->assertSame(ResolutionStatus::INDETERMINATE, $resolution->status());
        $this->assertNull($resolution->confidence());
    }
}
