<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Prototypes\Statement;
use PHPUnit\Framework\TestCase;

class MagicHandleProbe
{
    public int $calls = 0;

    public function __call(string $name, array $arguments): mixed
    {
        $this->calls++;
        return $this;
    }
}

class ConcreteHandleProbe
{
    public function handle(): array
    {
        return ['asset' => 'artifact-42'];
    }
}

class StatementSnapshotSafetyTest extends TestCase
{
    public function testSnapshotDoesNotInvokeMagicHandleFallback(): void
    {
        $source = new MagicHandleProbe();
        $statement = new Statement([
            'type' => Statement::DECLARATION,
            'primary' => 'subject',
            'predicate' => 'has',
            'source' => $source,
        ]);

        $snapshot = $statement->toArray();

        self::assertSame(0, $source->calls);
        self::assertSame(MagicHandleProbe::class, $snapshot['source']['@type']);
        self::assertSame(spl_object_id($source), $snapshot['source']['@object_id']);
    }

    public function testSnapshotPreservesExplicitConcreteHandleValues(): void
    {
        $statement = new Statement([
            'type' => Statement::DECLARATION,
            'primary' => 'subject',
            'predicate' => 'has',
            'source' => new ConcreteHandleProbe(),
        ]);

        self::assertSame(
            ['asset' => 'artifact-42'],
            $statement->toArray()['source']['@handle']
        );
    }

}
