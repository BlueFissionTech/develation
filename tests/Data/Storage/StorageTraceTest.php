<?php

namespace BlueFission\Tests\Data\Storage;

use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\Traceable;
use BlueFission\Data\Storage\Storage;
use BlueFission\Obj;
use PHPUnit\Framework\TestCase;

class StorageTraceChild extends Obj
{
    use Traceable;
}

class StorageTraceProbe extends Storage
{
    public function source(object $source): void
    {
        $this->_source = $source;
    }

    public function probe(): mixed
    {
        return $this->traceStorageOperation('probe', function () {
            $child = $this->_source->beginTrace('database.query');
            $this->_source->completeTrace($child, ['status' => 'success']);
            return $this;
        });
    }
}

class StorageTraceTest extends TestCase
{
    public function testStorageOperationCorrelatesItsTraceableSource(): void
    {
        $storage = new StorageTraceProbe();
        $source = new StorageTraceChild();
        $storage->enableTrace();
        $source->enableTrace();
        $storage->source($source);

        $storage->probe();

        $root = $storage->trace();
        self::assertInstanceOf(Record::class, $root);
        $tree = $storage->traceRequestAggregate($root, true);
        self::assertCount(1, $tree['children']);
        self::assertSame('database.query', array_values($tree['children'][0]['records'])[0]['operation']);
    }
}
