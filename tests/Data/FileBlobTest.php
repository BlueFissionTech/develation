<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\File;
use BlueFission\Data\FileSystem;
use BlueFission\Data\Exceptions\UnboundBlobException;
use BlueFission\Data\Exceptions\InvalidFileTargetException;
use BlueFission\Exceptions\NotImplementedException;
use BlueFission\Tests\Support\TestEnvironment;

require_once __DIR__ . '/../Support/TestEnvironment.php';

use BlueFission\Data\Exceptions\FileReadException;

class FileBlobTest extends \PHPUnit\Framework\TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TestEnvironment::tempDir('bf_blob');
    }

    protected function tearDown(): void
    {
        TestEnvironment::removeDir($this->directory);
    }

    private function filesystem(string $name = 'document.bin', array $config = []): FileSystem
    {
        $filesystem = new FileSystem(array_merge([
            'root' => $this->directory,
            'filter' => [],
            'stripSlashes' => false,
            'atomicReplace' => false,
        ], $config));
        $filesystem->filename = $name;
        return $filesystem;
    }

    public function testFileRemainsBufferOnlyUntilBound(): void
    {
        $file = (new File())->contents('first')->append(' second');
        $this->assertSame('first second', $file->contents());
        $this->assertFalse($file->isBound());

        try {
            $file->read();
            $this->fail('An unbound read must fail deliberately.');
        } catch (UnboundBlobException $exception) {
            $this->assertStringContainsString('buffer-only', $exception->getMessage());
        }

        $this->assertSame('first second', $file->contents());

        $this->expectException(UnboundBlobException::class);
        $file->write();
    }

    public function testFileBindsToGlobAndReplacesBytesExactly(): void
    {
        $bytes = "C:\\data\\vectors\r\nJSON: {\"path\":\"C:\\\\data\"}\nUnicode: café\0binary";
        $filesystem = $this->filesystem();
        $file = (new File())->bind($filesystem)->contents($bytes);

        $this->assertTrue($file->isBound());
        $file->write();
        $this->assertSame($bytes, file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'document.bin'));

        $shorter = '0';
        $file->contents($shorter)->write();
        $this->assertSame($shorter, file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'document.bin'));

        $file->contents('')->write();
        $this->assertSame('', file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'document.bin'));
        $file->contents('repeated')->write();
        $file->write();
        $this->assertSame('repeated', file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'document.bin'));

        $binary = "A\0B\xff";
        $file->contents($binary)->write();
        $this->assertSame($binary, file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'document.bin'));
        $this->assertSame($binary, $file->read()->contents());
    }

    public function testAtomicReplacementPreservesExactBytes(): void
    {
        $bytes = "line one\r\nline two\\literal";
        $filesystem = $this->filesystem('atomic.txt', ['atomicReplace' => true]);
        $filesystem->replace($bytes);
        $this->assertSame($bytes, file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'atomic.txt'));
    }

    public function testFilesystemAppendIsDistinctFromBlobBufferAppend(): void
    {
        $filesystem = $this->filesystem('append.txt');
        $filesystem->replace('disk');
        $filesystem->append(' bytes');
        $this->assertSame('disk bytes', file_get_contents($this->directory . DIRECTORY_SEPARATOR . 'append.txt'));

        $file = (new File())->contents('buffer')->append(' only');
        $this->assertSame('buffer only', $file->contents());
        $this->assertFileDoesNotExist($this->directory . DIRECTORY_SEPARATOR . 'buffer');
    }

    public function testMissingParentIsNotCreatedImplicitly(): void
    {
        $filesystem = $this->filesystem('missing/child.txt');
        $this->expectException(InvalidFileTargetException::class);
        $filesystem->replace('content');
    }

    public function testAppendOnceAndLockAreExplicitlyNotImplemented(): void
    {
        $filesystem = $this->filesystem();
        try {
            $filesystem->appendOnce('entry');
            $this->fail('appendOnce must remain an explicit stub.');
        } catch (NotImplementedException $exception) {
            $this->assertStringContainsString('NOT IMPLEMENTED', $exception->getMessage());
        }

        try {
            $filesystem->lock();
            $this->fail('lock must remain an explicit stub.');
        } catch (NotImplementedException $exception) {
            $this->assertArrayHasKey($this->directory . DIRECTORY_SEPARATOR . 'document.bin', FileSystem::lockRegistry());
        }
    }

    public function testSlashStrippingIsOptIn(): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . 'slashes.txt';
        file_put_contents($path, 'existing');
        $filesystem = $this->filesystem('slashes.txt');
        $filesystem->contents('C:\\data\\vectors')->write();
        $this->assertSame('C:\\data\\vectors', file_get_contents($path));

        $legacy = $this->filesystem('slashes.txt', ['stripSlashes' => true]);
        $legacy->contents('C:\\data\\vectors')->write();
        $this->assertSame('C:datavectors', file_get_contents($path));
    }

    public function testFailedReadPreservesBlobBuffer(): void
    {
        $filesystem = $this->filesystem('missing.txt');
        $file = (new File())->bind($filesystem)->contents('keep this buffer');

        try {
            $file->read();
            $this->fail('A missing target must raise a catchable read exception.');
        } catch (FileReadException $exception) {
            $this->assertSame('keep this buffer', $file->contents());
        }
    }

    public function testPathValidationRejectsTraversalAndNonRegularTargets(): void
    {
        $outside = TestEnvironment::tempDir('bf_glob_outside');
        try {
            $filesystem = $this->filesystem('../outside.txt');
            $this->expectException(InvalidFileTargetException::class);
            $filesystem->replace('must not escape');
        } finally {
            TestEnvironment::removeDir($outside);
        }
    }

    public function testPathValidationRejectsDirectoriesAndSymlinks(): void
    {
        $directory = $this->directory . DIRECTORY_SEPARATOR . 'nested-target';
        mkdir($directory);

        $filesystem = $this->filesystem('nested-target');
        try {
            $filesystem->replace('not a file');
            $this->fail('A directory must not be replaced as a regular file.');
        } catch (InvalidFileTargetException $exception) {
            $this->assertDirectoryExists($directory);
        }

        $outside = $this->directory . DIRECTORY_SEPARATOR . 'outside.txt';
        file_put_contents($outside, 'protected');
        $link = $this->directory . DIRECTORY_SEPARATOR . 'link.txt';
        if (!function_exists('symlink') || !@symlink($outside, $link)) {
            $this->markTestSkipped('Symbolic links are unavailable in this test environment.');
        }

        $linked = $this->filesystem('link.txt');
        try {
            $linked->replace('must not follow link');
            $this->fail('A symbolic-link target must be rejected.');
        } catch (InvalidFileTargetException $exception) {
            $this->assertSame('protected', file_get_contents($outside));
        }

        $linkedReader = (new File())->bind($linked)->contents('preserve me');
        try {
            $linkedReader->read();
            $this->fail('A symbolic-link read target must be rejected.');
        } catch (InvalidFileTargetException $exception) {
            $this->assertSame('preserve me', $linkedReader->contents());
        }
    }

    public function testConfiguredGlobSupportsPathsWithSpaces(): void
    {
        $name = 'report with spaces.bin';
        $bytes = "literal\\\\slashes\r\nA\0B\xff";
        $filesystem = $this->filesystem($name);
        $file = (new File())->bind($filesystem)->contents($bytes);

        $file->write();
        $this->assertSame($bytes, file_get_contents($this->directory . DIRECTORY_SEPARATOR . $name));
        $this->assertSame($bytes, $file->read()->contents());
    }

    public function testConfiguredPersistenceDefaultsAreExplicit(): void
    {
        $filesystem = $this->filesystem();
        $this->assertFalse($filesystem->config('stripSlashes'));
        $this->assertFalse($filesystem->config('atomicReplace'));
    }


}
