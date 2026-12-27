<?php

namespace BlueFission\\Tests\\Data\\Storage;

use BlueFission\\Data\\Storage\\Local;
use BlueFission\\Data\\Storage\\Memory;
use BlueFission\\Data\\Storage\\Spreadsheet;
use PHPUnit\\Framework\\TestCase;

final class MountableStorageTest extends TestCase
{
    public function testLocalStorageExposesTopLevelRecords(): void
    {
        $storage = new Local();
        $storage->activate();
        $storage->contents([
            'alpha' => ['value' => 1],
            'beta' => 'two',
            'gamma' => null,
        ]);
        $storage->write();

        $items = $storage->mountContents();

        $this->assertSame(['alpha', 'beta', 'gamma'], array_keys($items));
        $this->assertSame('storage/record', $items['alpha']['type']);
        $this->assertSame(['value' => 1], $items['alpha']['payload']);
        $this->assertNull($items['gamma']['payload']);
    }

    public function testLocalStorageSupportsKeyAddressingAndPagination(): void
    {
        $storage = new Local();
        $storage->activate();
        $storage->contents(['alpha' => 1, 'beta' => 2, 'gamma' => 3]);
        $storage->write();

        $this->assertSame(['beta'], array_keys($storage->mountContents('beta')));
        $this->assertSame(['beta'], array_keys($storage->mountContents(null, ['offset' => 1, 'limit' => 1])));
        $this->assertSame([], $storage->mountContents('missing'));
    }

    public function testMemoryStorageExposesDecodedRecordsWithoutChangingReadPosition(): void
    {
        $storage = new Memory(['target' => 'memory']);
        $storage->activate();
        $storage->contents(['alpha' => 1, 'beta' => ['value' => 2]]);
        $storage->write();

        $items = $storage->mountContents(null, ['offset' => 1]);
        $this->assertSame(['beta'], array_keys($items));
        $this->assertSame(['value' => 2], $items['beta']['payload']);

        $storage->read();
        $this->assertSame(['alpha' => 1, 'beta' => ['value' => 2]], $storage->contents());
    }

    public function testMemoryStorageExposesScalarPayloadAsValueRecord(): void
    {
        $storage = new Memory(['target' => 'memory']);
        $storage->activate();
        $storage->contents('single value');
        $storage->write();

        $items = $storage->mountContents();
        $this->assertSame(['value'], array_keys($items));
        $this->assertSame('single value', $items['value']['payload']);
    }

    public function testSpreadsheetMountsCsvRowsUsingHeaderNames(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'develation-');
        file_put_contents($path, "id,title\n1,First\n2,Second\n");

        try {
            $storage = new Spreadsheet(['location' => $path]);
            $storage->activate();
            $items = $storage->mountContents();

            $this->assertSame(['1', '2'], array_keys($items));
            $this->assertSame(['id' => '1', 'title' => 'First'], $items['1']['payload']);
            $this->assertSame(['id' => '2', 'title' => 'Second'], $items['2']['payload']);
        } finally {
            @unlink($path);
        }
    }
}
