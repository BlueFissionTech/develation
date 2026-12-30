<?php
namespace BlueFission\Tests\Data\Storage;

use BlueFission\Data\Storage\Storage;
use BlueFission\Data\Storage\Disk;
use BlueFission\Data\FileSystem;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Tests\Support\TestEnvironment;

require_once __DIR__ . '/../../Support/TestEnvironment.php';
 
class DiskTest extends StorageTest {
 
 	static $classname = 'BlueFission\Data\Storage\Disk';

 	static $configuration = [ 'location'=>'', 'name'=>'storage.tmp' ];

	private string $tempDir;

	public function setUp(): void
	{
	    $this->tempDir = TestEnvironment::tempDir('bf_disk');
	    static::$configuration['location'] = $this->tempDir;
	    $this->object = new static::$classname(static::$configuration);
	}

	public function tearDown(): void
	{
	    TestEnvironment::removeDir($this->tempDir);
	    unset($this->object);
	}

	public function testStorageCanActivate()
	{
		$this->object->activate();
		$this->assertEquals(Storage::STATUS_SUCCESSFUL_INIT, $this->object->status());
	}

	public function testDeactivateAndRepeatedActivateReleaseOwnedSources(): void
	{
		$disk = new class(static::$configuration) extends Disk {
			public function source(): ?FileSystem
			{
				return $this->_source;
			}
		};
		$handle = new \ReflectionProperty(FileSystem::class, '_handle');

		$disk->activate();
		$first = $disk->source();
		$this->assertNotNull($first);
		$this->assertNotNull($handle->getValue($first));

		$disk->deactivate();
		$this->assertNull($disk->source());
		$this->assertNull($handle->getValue($first));

		$disk->activate();
		$second = $disk->source();
		$this->assertNotNull($second);
		$this->assertNotNull($handle->getValue($second));

		$disk->activate();
		$third = $disk->source();
		$this->assertNotNull($third);
		$this->assertNotSame($second, $third);
		$this->assertNull($handle->getValue($second));
		$this->assertNotNull($handle->getValue($third));

		$disk->deactivate();
		$this->assertNull($handle->getValue($third));
	}

	public function testFilesystemCanExposeDirectoryEntriesAsMountableAssets(): void
	{
		$this->object->activate();

		$nested = $this->tempDir . DIRECTORY_SEPARATOR . 'nested';
		mkdir($nested);
		file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'readme.txt', 'hello');
		file_put_contents($nested . DIRECTORY_SEPARATOR . 'inside.txt', 'inside');
		file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.hidden', 'hidden');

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
		$this->object->activate();
		
		file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'keep.txt', 'keep');
		file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'skip.log', 'skip');
		$outside = dirname($this->tempDir) . DIRECTORY_SEPARATOR . basename($this->tempDir) . '-outside';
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

	public function testStorageCanWriteFields()
	{
		$this->object->activate();
		$this->object->var1 = 'checking';
		$this->object->var2 = 'confirming';
		$this->object->write();

		$filePath = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		if (!file_exists($filePath)) {
			$this->fail('File ' . $filePath . ' not found.');
		}

		$this->assertEquals('{"var1":"checking","var2":"confirming"}', file_get_contents($filePath));

		$this->object->read();
		$this->assertEquals(['var1' => 'checking', 'var2' => 'confirming'], $this->object->contents());
	}

	public function testStorageCanWriteContentOverFields()
	{
		$this->object->activate();
		$this->object->var1 = 'checking';
		$this->object->var2 = 'confirming';
		$this->object->contents("Testing.");
		$this->object->write();

		$filePath = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		if (!file_exists($filePath)) {
			$this->fail('File ' . $filePath . ' not found.');
		}

		$this->assertEquals('Testing.', file_get_contents($filePath));

		$this->object->read();
		$this->assertEquals('Testing.', $this->object->contents());
	}

	public function testSourceWriteRequiresFreshSavedConfirmation(): void
	{
		$disk = new class(static::$configuration) extends Disk {
			public function useSource(FileSystem $source): void
			{
				$this->_source = $source;
			}
		};
		$source = new class extends FileSystem {
			public bool $saveSucceeds = true;

			public function flush()
			{
				return $this;
			}

			protected function _write(): void
			{
				$this->trigger(
					$this->saveSucceeds ? [Event::SUCCESS, Event::SAVED] : [Event::FAILURE],
					new Meta(when: Action::SAVE)
				);
			}
		};
		$disk->useSource($source);

		$disk->contents('first');
		$disk->write();
		$this->assertSame(Storage::STATUS_SUCCESS, $disk->status());

		$source->saveSucceeds = false;
		$disk->contents('second');
		$disk->write();
		$this->assertSame(Storage::STATUS_FAILED, $disk->status());

		$source->saveSucceeds = true;
		$disk->contents('third');
		$disk->write();
		$this->assertSame(Storage::STATUS_SUCCESS, $disk->status());
	}

	public function testSourceReadRequiresFreshReadConfirmationWithoutReplacingCachedContents(): void
	{
		$disk = new class(static::$configuration) extends Disk {
			public function useSource(FileSystem $source): void
			{
				$this->_source = $source;
			}
		};
		$source = new class extends FileSystem {
			public bool $readSucceeds = false;
			public string $nextContents = '';

			protected function _read(): void
			{
				if ($this->readSucceeds) {
					$this->contents($this->nextContents);
					$this->trigger(Event::READ, new Meta(when: Action::READ));
				} else {
					$this->trigger(Event::FAILURE, new Meta(when: Action::READ));
				}
			}
		};
		$disk->useSource($source);
		$disk->contents('cached');
		$source->contents('stale source');

		$disk->read();
		$this->assertSame(Storage::STATUS_FAILED, $disk->status());
		$this->assertSame('cached', $disk->contents());

		$source->readSucceeds = true;
		$source->nextContents = "fresh\0bytes";
		$disk->read();
		$this->assertSame(Storage::STATUS_SUCCESS, $disk->status());
		$this->assertSame("fresh\0bytes", $disk->contents());

		$source->readSucceeds = false;
		$disk->read();
		$this->assertSame(Storage::STATUS_FAILED, $disk->status());
		$this->assertSame("fresh\0bytes", $disk->contents());
	}

	public function testFreshReadModifyWriteKeepsJsonFields(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, '{"marker":{"value":"before"},"unchanged":"keep"}');
		$this->object->activate();
		$this->object->read();
		$this->assertSame(
			['marker' => ['value' => 'before'], 'unchanged' => 'keep'],
			$this->object->contents()
		);
		$this->object->assign(['marker' => ['value' => 'after']])->write();

		$this->assertSame(
			['marker' => ['value' => 'after'], 'unchanged' => 'keep'],
			json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR)
		);

		$this->object->read();
		$this->assertSame(
			['marker' => ['value' => 'after'], 'unchanged' => 'keep'],
			$this->object->contents()
		);
	}

	public function testExplicitRawContentsAfterReadStillOverridesFields(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, '{"marker":"before"}');
		$this->object->activate();
		$this->object->read();
		$this->object->contents('raw replacement');
		$this->object->assign(['marker' => 'after'])->write();

		$this->assertSame('raw replacement', file_get_contents($path));
	}

	public function testExplicitEmptyRawContentsReplaceExistingBytes(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, 'previous bytes');
		$this->object->activate();
		$this->object->contents('');
		$this->object->write();

		$this->assertSame('', file_get_contents($path));
		$this->assertSame(Storage::STATUS_SUCCESS, $this->object->status());
	}

	public function testExplicitZeroRawContentsReplaceExistingBytes(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, 'previous bytes');
		$this->object->activate();
		$this->object->contents('0');
		$this->object->write();

		$this->assertSame('0', file_get_contents($path));
		$this->assertSame(Storage::STATUS_SUCCESS, $this->object->status());
	}

	public function testRawBinaryContentsSurviveWriteAndRead(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		$bytes = "\x00\x01\xff\\raw";
		$this->object->activate();
		$this->object->contents($bytes);
		$this->object->write();

		$this->assertSame($bytes, file_get_contents($path));
		$this->object->read();
		$this->assertSame($bytes, $this->object->contents());
	}

	public function testEmptyJsonObjectCanGainFieldsWithoutChangingItsShape(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, '{}');
		$this->object->activate()->read()->write();
		$this->assertSame('{}', file_get_contents($path));

		$this->object->assign(['marker' => 'added'])->write();
		$this->assertSame('{"marker":"added"}', file_get_contents($path));
	}

	public function testScalarJsonReadRemainsRawWithoutFieldAssignment(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, 'null');
		$this->object->activate()->read()->write();
		$this->assertSame('null', file_get_contents($path));
	}

	public function testArrayContentsDoNotOverwriteExistingBytes(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, "existing\0bytes");
		$this->object->activate();
		$this->object->contents(['channel' => ['message']]);
		$this->object->write();

		$this->assertSame(Storage::STATUS_FAILED, $this->object->status());
		$this->assertSame("existing\0bytes", file_get_contents($path));
	}

	public function testEmptyArrayContentsDoNotFallBackToFieldSerialization(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, 'original');
		$this->object->activate();
		$this->object->contents([]);
		$this->object->write();

		$this->assertSame(Storage::STATUS_FAILED, $this->object->status());
		$this->assertSame('original', file_get_contents($path));
	}

	public function testNonStringableObjectDoesNotOverwriteExistingBytes(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		file_put_contents($path, 'original');
		$this->object->activate();
		$this->object->contents(new \stdClass());
		$this->object->write();

		$this->assertSame(Storage::STATUS_FAILED, $this->object->status());
		$this->assertSame('original', file_get_contents($path));
	}

	public function testStringableRawContentsRetainExistingWriteBehavior(): void
	{
		$path = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		$this->object->activate();
		$this->object->contents(new class implements \Stringable {
			public function __toString(): string { return 'stringable'; }
		});
		$this->object->write();

		$this->assertSame(Storage::STATUS_SUCCESS, $this->object->status());
		$this->assertSame('stringable', file_get_contents($path));
	}
	public function testStorageDeleteRequiresSourceEventAndVerifiedAbsence(): void
	{
		$this->object->activate();
		$filePath = $this->tempDir . DIRECTORY_SEPARATOR . 'storage.tmp';
		$this->assertFileExists($filePath);

		$this->object->delete();

		$this->assertFileDoesNotExist($filePath);
		$this->assertSame(Storage::STATUS_SUCCESS, $this->object->status());
	}

}
