<?php

namespace BlueFission\Tests\Data\Executors;

use BlueFission\Data\Executors\FileSystemExecutor;
use BlueFission\Data\FileSystem;
use BlueFission\Data\Resolvers\FileSystemResolver;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\ResolutionStatus;
use BlueFission\Prototypes\Statement;
use PHPUnit\Framework\TestCase;
use SplFileInfo;

final class FileSystemExecutorTest extends TestCase
{
    private string $root;
    private FileSystemExecutor $executor;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'develation-fs-' . bin2hex(random_bytes(6));
        mkdir($this->root, 0777, true);
        $this->executor = new FileSystemExecutor($this->root);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $entry) {
                if ($entry->isDir()) {
                    rmdir($entry->getPathname());
                } else {
                    unlink($entry->getPathname());
                }
            }
            rmdir($this->root);
        }
    }

    public function testCrudMacrosExecuteAndResolveFilesystemEvidence(): void
    {
        $create = new Operation(
            Macro::crud('create', 'report.txt', ['contents' => 'first']),
            $this->executor,
            [$this->executor, 'observe'],
            new FileSystemResolver()
        );
        $create->addExpectation(new Statement([
            'subject' => 'report.txt',
            'predicate' => 'contents',
            'object' => 'first',
        ]));

        $created = $create->execute();
        $this->assertSame('create', $created['action']);
        $this->assertSame(ResolutionStatus::RESOLVED, $create->resolution()?->status());
        $this->assertSame('first', file_get_contents($this->root . DIRECTORY_SEPARATOR . 'report.txt'));

        $read = new Operation(
            Macro::crud('read', 'report.txt'),
            $this->executor,
            [$this->executor, 'observe'],
            new FileSystemResolver()
        );
        $read->addExpectation(new Statement([
            'subject' => 'report.txt',
            'predicate' => 'contents',
            'object' => 'first',
        ]));
        $this->assertSame('first', $read->execute());
        $this->assertSame(ResolutionStatus::RESOLVED, $read->resolution()?->status());

        $update = new Operation(
            Macro::crud('update', 'report.txt'),
            $this->executor,
            [$this->executor, 'observe'],
            new FileSystemResolver()
        );
        $update->addExpectation(new Statement([
            'subject' => 'report.txt',
            'predicate' => 'contents',
            'object' => 'second',
        ]));
        $updated = $update->execute(['contents' => 'second']);
        $this->assertSame(6, $updated['bytes']);
        $this->assertSame('second', file_get_contents($this->root . DIRECTORY_SEPARATOR . 'report.txt'));
        $this->assertSame(ResolutionStatus::RESOLVED, $update->resolution()?->status());

        $delete = new Operation(
            Macro::crud('delete', 'report.txt'),
            $this->executor,
            [$this->executor, 'observe'],
            new FileSystemResolver()
        );
        $delete->addExpectation(new Statement([
            'subject' => 'report.txt',
            'predicate' => 'exists',
            'object' => false,
        ]));
        $this->assertTrue($delete->execute()['deleted']);
        $this->assertSame(ResolutionStatus::RESOLVED, $delete->resolution()?->status());
        $this->assertFileDoesNotExist($this->root . DIRECTORY_SEPARATOR . 'report.txt');
    }

    public function testFilesystemExecutorAcceptsObjectAwarePathSubjects(): void
    {
        $path = $this->root . DIRECTORY_SEPARATOR . 'object.txt';
        file_put_contents($path, 'object value');

        $macro = (new Macro('filesystem.read'))
            ->subject(new SplFileInfo($path))
            ->predicate('read');

        $operation = new Operation($macro, $this->executor);
        $this->assertSame('object value', $operation->execute());

        $file = new FileSystem($path);
        $fileOperation = new Operation(
            (new Macro('filesystem.read'))->subject($file)->predicate('read'),
            $this->executor
        );
        $this->assertSame('object value', $fileOperation->execute());
    }


    public function testIndirectObjectCanSupplyTheFilesystemBaseLocation(): void
    {
        $directory = $this->root . DIRECTORY_SEPARATOR . 'subdir';
        mkdir($directory);

        $macro = (new Macro('filesystem.create'))
            ->subject('nested.txt')
            ->predicate('create')
            ->object('nested data')
            ->indirectObject('subdir');

        $operation = new Operation($macro, $this->executor);
        $result = $operation->execute();

        $this->assertSame('create', $result['action']);
        $this->assertSame('nested data', file_get_contents($directory . DIRECTORY_SEPARATOR . 'nested.txt'));
    }

    public function testFilesystemExecutorRejectsTargetsOutsideConfiguredRoot(): void
    {
        $operation = new Operation(
            Macro::crud('create', '../outside.txt', ['contents' => 'blocked']),
            $this->executor
        );

        $this->expectException(\RuntimeException::class);
        $operation->execute();
    }

    public function testCreateDoesNotOverwriteUnlessExplicitlyRequested(): void
    {
        file_put_contents($this->root . DIRECTORY_SEPARATOR . 'existing.txt', 'original');

        $operation = new Operation(
            Macro::crud('create', 'existing.txt', ['contents' => 'replacement']),
            $this->executor
        );

        $this->expectException(\RuntimeException::class);
        $operation->execute();
    }
}
