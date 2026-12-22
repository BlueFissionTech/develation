<?php

namespace BlueFission\Tests\Cli\Tools;

use BlueFission\Cli\Tools\CommandRegistry;
use PHPUnit\Framework\TestCase;

class CommandRegistryTest extends TestCase
{
    public function testRegistryStartsEmpty(): void
    {
        $registry = new CommandRegistry();

        $this->assertSame([], $registry->all());
        $this->assertFalse($registry->has('help'));
    }

    public function testConsumerCanRegisterAndRetrieveCommands(): void
    {
        $registry = new CommandRegistry();
        $metadata = ['description' => 'List available resources'];

        $registry->register('list all resources', $metadata);

        $this->assertTrue($registry->has('list all resources'));
        $this->assertSame($metadata, $registry->get('list all resources'));
        $this->assertSame(['list all resources' => $metadata], $registry->all());
    }

    public function testRegistrationNormalizesWhitespaceAndReplacesExistingDefinition(): void
    {
        $registry = new CommandRegistry();
        $registry->register('  list   all resources ', ['version' => 1]);
        $registry->register('list all resources', ['version' => 2]);

        $this->assertSame(['version' => 2], $registry->get('list all resources'));
        $this->assertCount(1, $registry->all());
    }

    public function testEmptyCommandNamesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CommandRegistry())->register('   ');
    }

    public function testUnregisterAndClearOnlyAffectThisRegistry(): void
    {
        $first = new CommandRegistry();
        $second = new CommandRegistry();

        $first->register('help')->register('list all commands');
        $second->register('status');

        $this->assertTrue($first->unregister('help'));
        $this->assertFalse($first->unregister('help'));
        $this->assertTrue($second->has('status'));

        $first->clear();

        $this->assertSame([], $first->all());
        $this->assertTrue($second->has('status'));
    }
}
