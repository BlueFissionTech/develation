<?php

namespace BlueFission\Tests\Data\Storage;

use BlueFission\Data\Storage\Mongo;
use PHPUnit\Framework\TestCase;

class MongoMountProbe extends Mongo
{
    public function setSource(object $source): void
    {
        $this->_source = $source;
    }
}

class MongoMountTest extends TestCase
{
    public function testMountUsesAssignedDataAsDocumentFilter(): void
    {
        $source = new class {
            public array $filter = [];
            public function config(string $key, mixed $value = null): self
            {
                return $this;
            }
            public function find(string $collection, array $filter): self
            {
                $this->filter = $filter;
                return $this;
            }
            public function result(): array
            {
                return [(object)['_id' => 'record-1', 'tenant' => 'north']];
            }
        };

        $storage = new MongoMountProbe(['name' => 'records']);
        $storage->assign(['tenant' => 'north']);
        $storage->setSource($source);

        $items = $storage->mountContents();

        $this->assertSame(['tenant' => 'north'], $source->filter);
        $this->assertArrayHasKey('record-1', $items);
        $this->assertSame('north', $items['record-1']['payload']['tenant']);
    }

    public function testMountPathOverridesFilterIdentifier(): void
    {
        $source = new class {
            public array $filter = [];
            public function config(string $key, mixed $value = null): self
            {
                return $this;
            }
            public function find(string $collection, array $filter): self
            {
                $this->filter = $filter;
                return $this;
            }
            public function result(): array
            {
                return [(object)['_id' => 'record-2', 'tenant' => 'south']];
            }
        };

        $storage = new MongoMountProbe(['name' => 'records']);
        $storage->assign(['tenant' => 'south']);
        $storage->setSource($source);

        $items = $storage->mountContents('record-2');

        $this->assertSame(['tenant' => 'south', '_id' => 'record-2'], $source->filter);
        $this->assertArrayHasKey('record-2', $items);
    }
}
