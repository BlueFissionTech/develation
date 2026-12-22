<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Datasource\Datasource;
use PHPUnit\Framework\TestCase;

class ConfiguredDatasourceProbe extends Datasource
{
    protected $_defaults = [
        'name' => '',
    ];
}

class DatasourceTest extends TestCase
{
    public function testDatasourceExposesItsCollectionAsMountableContents(): void
    {
        $source = new ConfiguredDatasourceProbe();
        $collection = new \ReflectionProperty(Datasource::class, '_collection');
        $collection->setValue($source, [
            'first' => ['name' => 'One'],
            'second' => ['name' => 'Two'],
        ]);

        $this->assertTrue($source->isMountable());
        $this->assertSame(['first', 'second'], array_keys($source->mountContents()));
        $this->assertSame(['second'], array_keys($source->mountContents(null, ['offset' => 1])));
        $this->assertSame(['first' => ['name' => 'One']], $source->mountContents('first'));
        $this->assertSame([], $source->mountContents('missing'));
    }

    public function testConstructorKeepsConfigAndInitializesIndex(): void
    {
        $source = new ConfiguredDatasourceProbe(['name' => 'records']);

        $this->assertSame('records', $source->config('name'));
        $this->assertSame(-1, $source->index());
    }
}
