<?php
namespace BlueFission\Tests\Data;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Data\FileSystem;
use BlueFission\Tests\Support\TestEnvironment;

require_once __DIR__ . '/../Support/TestEnvironment.php';
 
class FileSystemTest extends \PHPUnit\Framework\TestCase {
 
	private string $testdirectory;

 	static $classname = 'BlueFission\Data\FileSystem';

 	protected $object;

 	static $configuration = [ 
 		'mode'=>'c+', 
 		'filter'=>[], 
 		'root'=>'', 
 		'doNotConfirm'=>'false', 
 		'lock'=>false 
 	];
	
	public function setUp(): void
	{
		$this->testdirectory = TestEnvironment::tempDir('bf_fs');
		static::$configuration['root'] = $this->testdirectory;
		$this->object = new static::$classname(static::$configuration);
	}

	public function tearDown(): void
	{
		TestEnvironment::removeDir($this->testdirectory);
	}

	public function testFilesystemCanExposeDirectoryEntriesAsMountableAssets(): void
	{
		$nested = $this->testdirectory . DIRECTORY_SEPARATOR . 'nested';
		mkdir($nested);
		file_put_contents($this->testdirectory . DIRECTORY_SEPARATOR . 'readme.txt', 'hello');
		file_put_contents($nested . DIRECTORY_SEPARATOR . 'inside.txt', 'inside');
		file_put_contents($this->testdirectory . DIRECTORY_SEPARATOR . '.hidden', 'hidden');

		$items = $this->object->mountContents();

		$this->assertArrayHasKey('readme.txt', $items);
		$this->assertArrayHasKey('nested', $items);
		$this->assertArrayNotHasKey('.hidden', $items);
		$this->assertSame('filesystem/file', $items['readme.txt']['type']);
		$this->assertSame('filesystem/directory', $items['nested']['type']);
		$this->assertSame('readme.txt', $items['readme.txt']['path']);
	}

	public function testFilesystemMountTraversalCanFilterAndStayWithinRoot(): void
	{
		file_put_contents($this->testdirectory . DIRECTORY_SEPARATOR . 'keep.txt', 'keep');
		file_put_contents($this->testdirectory . DIRECTORY_SEPARATOR . 'skip.log', 'skip');
		$outside = dirname($this->testdirectory) . DIRECTORY_SEPARATOR . basename($this->testdirectory) . '-outside';
		mkdir($outside);

		try {
			$this->assertSame(['keep.txt'], array_keys($this->object->mountContents(null, [
				'include_directories' => false,
				'pattern' => '*.txt',
			])));
			$this->assertSame([], $this->object->mountContents('../' . basename($outside)));
		} finally {
			rmdir($outside);
		}
	}

	public function testCanViewFolder()
	{
		touch($this->testdirectory.DIRECTORY_SEPARATOR.'testfile.txt');

		$dir = $this->object->listDir();
		$status = $this->object->status();
		
		$this->assertEquals(['testfile.txt'], $dir);
		$this->assertEquals('Success', $status);
	}

	public function testCanViewFolderWithConfiguredExtensionFilter()
	{
		touch($this->testdirectory.DIRECTORY_SEPARATOR.'keep.txt');
		touch($this->testdirectory.DIRECTORY_SEPARATOR.'skip.log');

		$this->object->filter(['.txt']);
		$dir = $this->object->listDir();

		$this->assertEquals(['keep.txt'], $dir);
	}

	public function testCanCreateDirectory()
	{
		$this->object->mkdir('filesystem');

		$dir = $this->object->listDir();

		$this->assertTrue(Arr::size($dir) > 0);
	}

	public function testCanCreateNestedDirectoryRecursively()
	{
		$this->object->mkdir('one'.DIRECTORY_SEPARATOR.'two'.DIRECTORY_SEPARATOR.'three', true);

		$this->assertTrue(FileSystem::directoryExists($this->testdirectory.DIRECTORY_SEPARATOR.'one'.DIRECTORY_SEPARATOR.'two'.DIRECTORY_SEPARATOR.'three'));
		$this->assertSame('Directory created successfully', $this->object->status());
	}

	public function testCreateDirectoryReportsExistingDirectory()
	{
		mkdir($this->testdirectory.DIRECTORY_SEPARATOR.'existing');

		$this->object->mkdir('existing', true);

		$this->assertSame('Directory already exists', $this->object->status());
	}

	public function testCreateDirectoryRejectsTargetsOutsideConfiguredRoot()
	{
		$this->object->mkdir('..'.DIRECTORY_SEPARATOR.'outside-root', true);

		$this->assertSame('Location is outside of allowed path.', $this->object->status());
		$this->assertFalse(FileSystem::directoryExists(Arr::join([FileSystem::pathDirectory($this->testdirectory), 'outside-root'], DIRECTORY_SEPARATOR)));
	}

	public function testCanCreateFile()
	{
		$this->object->filename = 'testfile.txt';
		$this->object->write();

		$this->assertTrue(FileSystem::fileExists($this->testdirectory.DIRECTORY_SEPARATOR.'testfile.txt'));
	}

	public function testWriteReplacesExistingFileWithEmptyStringAndZero()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'replacement.txt';
		file_put_contents($path, 'old contents');
		$this->object->filename = 'replacement.txt';

		$this->object->contents('')->write();
		$this->assertSame('', file_get_contents($path));

		file_put_contents($path, 'old contents');
		$this->object->contents('0')->write();
		$this->assertSame('0', file_get_contents($path));
	}

	public function testWriteWithoutContentsPreservesExistingTextFile(): void
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'existing.txt';
		$original = "Keep \\text and bytes\n";
		file_put_contents($path, $original);
		$this->object->filename = 'existing.txt';

		$this->object->write();

		$this->assertSame($original, file_get_contents($path));
	}

	public function testCanCopyFileToDirectory()
	{
		$source = $this->testdirectory.DIRECTORY_SEPARATOR.'source.txt';
		$targetDirectory = $this->testdirectory.DIRECTORY_SEPARATOR.'target';
		mkdir($targetDirectory);
		file_put_contents($source, 'copy me');

		$this->object->copy($targetDirectory, $source);

		$this->assertSame('Successfully copied file', $this->object->status());
		$this->assertSame('copy me', FileSystem::fileContents($targetDirectory.DIRECTORY_SEPARATOR.'source.txt'));
	}

	public function testMoveRemovesOriginalFile()
	{
		$source = $this->testdirectory.DIRECTORY_SEPARATOR.'move.txt';
		$targetDirectory = $this->testdirectory.DIRECTORY_SEPARATOR.'moved';
		mkdir($targetDirectory);
		file_put_contents($source, 'move me');

		$this->object->move($targetDirectory, $source);

		$this->assertFileDoesNotExist($source);
		$this->assertSame('move me', FileSystem::fileContents($targetDirectory.DIRECTORY_SEPARATOR.'move.txt'));
	}

	public function testStaticFileExistsChecksConcretePathWithoutConstructingStorage()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'wrapper.php';
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing.php';
		touch($path);

		$this->assertTrue(FileSystem::fileExists($path));
		$this->assertFalse(FileSystem::fileExists($missing));
		$this->assertFalse(FileSystem::fileExists($this->testdirectory));
		$this->assertFileDoesNotExist($missing);
	}

	public function testStaticDirectoryExistsChecksConcretePathWithoutConstructingStorage()
	{
		$directory = $this->testdirectory.DIRECTORY_SEPARATOR.'nested';
		$file = $this->testdirectory.DIRECTORY_SEPARATOR.'sample.txt';
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing';
		mkdir($directory);
		touch($file);

		$this->assertTrue(FileSystem::directoryExists($directory));
		$this->assertFalse(FileSystem::directoryExists($file));
		$this->assertFalse(FileSystem::directoryExists($missing));
		$this->assertDirectoryDoesNotExist($missing);
	}

	public function testStaticIsReadableChecksConcretePathWithoutConstructingStorage()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'readable.txt';
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing-readable.txt';
		touch($path);

		$this->assertTrue(FileSystem::isReadable($path));
		$this->assertTrue(FileSystem::isReadable($this->testdirectory));
		$this->assertFalse(FileSystem::isReadable($missing));
		$this->assertFileDoesNotExist($missing);
	}

	public function testStaticIsWritableChecksFilesAndMissingTargetsWithoutCreatingThem()
	{
		$directory = $this->testdirectory.DIRECTORY_SEPARATOR.'path with spaces';
		mkdir($directory);
		$existing = $directory.DIRECTORY_SEPARATOR.'existing file.txt';
		$missing = $directory.DIRECTORY_SEPARATOR.'missing file.txt';
		$missingParent = $directory.DIRECTORY_SEPARATOR.'missing parent';
		file_put_contents($existing, 'unchanged');

		$this->assertTrue(FileSystem::isWritable($existing));
		$this->assertTrue(FileSystem::isWritable($missing));
		$this->assertFalse(FileSystem::isWritable($missingParent.DIRECTORY_SEPARATOR.'file.txt'));
		$this->assertFalse(FileSystem::isWritable($directory));
		$this->assertFalse(FileSystem::isWritable(null));
		$this->assertFalse(FileSystem::isWritable(''));
		$this->assertSame('unchanged', file_get_contents($existing));
		$this->assertFileDoesNotExist($missing);
		$this->assertDirectoryDoesNotExist($missingParent);
	}

	public function testStaticIsWritableFollowsPlatformReadOnlyResult()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'read only.txt';
		file_put_contents($path, 'unchanged');
		chmod($path, 0444);
		clearstatcache(true, $path);

		try {
			$this->assertSame(is_writable($path), FileSystem::isWritable($path));
			$this->assertSame('unchanged', file_get_contents($path));
		} finally {
			chmod($path, 0666);
		}
	}

	public function testStaticFileContentsReadsConcretePathWithoutConstructingStorage()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'contents.txt';
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing-contents.txt';
		file_put_contents($path, 'file contents');

		$this->assertSame('file contents', FileSystem::fileContents($path));
		$this->assertNull(FileSystem::fileContents($missing));
		$this->assertFileDoesNotExist($missing);
	}

	public function testBoundedFileContentsReturnsOnlyCompleteRegularFileBytes()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'bounded file.txt';
		file_put_contents($path, "A\\B\nC");

		$this->assertSame("A\\B\nC", FileSystem::fileContentsBounded($path, 5));
		$this->assertSame("A\\B\nC", FileSystem::fileContentsBounded($path, 8192));
		$this->assertSame('', FileSystem::fileContentsBounded($this->emptyFile(), 0));
	}

	public function testLockedLegacyReadAcceptsEmptyFile()
	{
		$path = $this->emptyFile();
		$filesystem = new FileSystem([
			'root' => $this->testdirectory,
			'mode' => 'rb',
			'lock' => true,
			'filter' => [],
		]);

		try {
			$filesystem->open($path);
			$this->assertTrue($filesystem->isLocked());
			$this->assertSame('', $filesystem->read()->contents());
		} finally {
			$filesystem->close();
		}
	}

	public function testBoundedFileContentsRejectsOversizeWithoutReturningPartialBytes()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'oversize.txt';
		file_put_contents($path, '123456');

		$this->expectException(\LengthException::class);
		FileSystem::fileContentsBounded($path, 5);
	}

	public function testBoundedReadRejectsGrowthAfterInitialSizeCheck()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'growing.txt';
		$handle = fopen($path, 'w+b');
		$this->assertNotFalse($handle);

		try {
			fwrite($handle, 'abc');
			fflush($handle);
			$this->assertSame(3, fstat($handle)['size']);

			// Grow the same regular file after the size check, before the read.
			fwrite($handle, 'de');
			fflush($handle);
			rewind($handle);

			$reader = new \ReflectionMethod(FileSystem::class, 'readBoundedHandle');
			$this->expectException(\LengthException::class);
			$reader->invoke(null, $handle, 3);
		} finally {
			fclose($handle);
		}
	}

	public function testBoundedFileContentsMeasuresBytesNotCharacters()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'unicode.txt';
		file_put_contents($path, "\xc3\xa9");

		$this->assertSame("\xc3\xa9", FileSystem::fileContentsBounded($path, 2));
		$this->expectException(\LengthException::class);
		FileSystem::fileContentsBounded($path, 1);
	}

	public function testBoundedFileContentsRejectsMissingDirectoryAndStreamTargets()
	{
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing.txt';
		try {
			FileSystem::fileContentsBounded($missing, 10);
			$this->fail('A missing file must fail.');
		} catch (\RuntimeException $exception) {
			$this->assertFileDoesNotExist($missing);
		}

		foreach ([$this->testdirectory, 'php://memory', 'file://'.$this->testdirectory, 'data:text/plain,abc'] as $target) {
			try {
				FileSystem::fileContentsBounded($target, 10);
				$this->fail('A directory or stream wrapper must fail.');
			} catch (\UnexpectedValueException|\InvalidArgumentException $exception) {
				$this->assertNotSame('', $exception->getMessage());
			}
		}
	}

	public function testBoundedFileContentsRejectsNegativeLimits()
	{
		$this->expectException(\InvalidArgumentException::class);
		FileSystem::fileContentsBounded($this->emptyFile(), -1);
	}

	private function emptyFile(): string
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'empty.txt';
		file_put_contents($path, '');
		return $path;
	}

	public function testStaticFileBasenameReturnsConcretePathBasename()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'basename.txt';

		$this->assertSame('basename.txt', FileSystem::fileBasename($path));
		$this->assertNull(FileSystem::fileBasename(null));
	}

	public function testReadOnlyExistsProbeAcceptsAssociativeConfigArray()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'existing.txt';
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing.txt';
		touch($path);

		$filesystem = new FileSystem([
			'root' => $this->testdirectory,
			'filter' => [],
			'doNotConfirm' => true,
		]);

		$this->assertTrue($filesystem->exists($path));
		$this->assertFalse($filesystem->exists($missing));
		$this->assertFileDoesNotExist($missing);
	}

	public function testLinesReadsFileContentsAsIterableValues()
	{
		$path = $this->testdirectory.DIRECTORY_SEPARATOR.'names.txt';
		file_put_contents($path, 'Ada'.PHP_EOL.'Grace');

		$filesystem = new FileSystem($path);

		$this->assertSame(['Ada', 'Grace'], $filesystem->lines());
	}

	public function testAbsolutePathsReadIdenticalBytesWithPortableSeparators()
	{
		$directory = $this->testdirectory.DIRECTORY_SEPARATOR.'path with spaces';
		mkdir($directory);
		$nativePath = $directory.DIRECTORY_SEPARATOR.'sample.txt';
		$content = 'portable file contents';
		file_put_contents($nativePath, $content);
		$forwardDirectory = Str::replace($directory, '\\', '/');
		$paths = [$nativePath, $forwardDirectory.'/sample.txt', $forwardDirectory.'/./sample.txt'];

		foreach ($paths as $path) {
			foreach ([true, false] as $constructorPath) {
				$filesystem = $constructorPath ? new FileSystem($path) : new FileSystem();
				try {
					$constructorPath ? $filesystem->open() : $filesystem->open($path);
					$this->assertSame($content, $filesystem->read()->contents(), $path);
				} finally {
					$filesystem->close();
				}
			}
		}
	}

	public function testLinesCanSplitInMemoryContents()
	{
		$filesystem = new FileSystem([
			'root' => $this->testdirectory,
			'filter' => [],
			'doNotConfirm' => true,
		]);
		$filesystem->contents('alpha|beta|gamma');

		$this->assertSame(['alpha', 'beta', 'gamma'], $filesystem->lines('|'));
	}

	public function testLinesReturnsEmptyListForMissingFileWithoutCreatingIt()
	{
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing-lines.txt';
		$filesystem = new FileSystem($missing);

		$this->assertSame([], $filesystem->lines());
		$this->assertFileDoesNotExist($missing);
	}

	public function testEntriesReturnsSortedDirectoryValues()
	{
		touch($this->testdirectory.DIRECTORY_SEPARATOR.'zeta.txt');
		touch($this->testdirectory.DIRECTORY_SEPARATOR.'alpha.txt');

		$filesystem = new FileSystem([
			'root' => $this->testdirectory,
			'filter' => [],
			'doNotConfirm' => true,
		]);

		$this->assertSame(['alpha.txt', 'zeta.txt'], $filesystem->entries());
	}

	public function testEntriesReturnsEmptyListForMissingDirectoryWithoutCreatingIt()
	{
		$missing = $this->testdirectory.DIRECTORY_SEPARATOR.'missing-directory';
		$filesystem = new FileSystem([
			'root' => $missing,
			'filter' => [],
			'doNotConfirm' => true,
		]);

		$this->assertSame([], $filesystem->entries());
		$this->assertDirectoryDoesNotExist($missing);
	}
}
