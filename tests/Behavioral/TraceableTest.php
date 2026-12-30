<?php

namespace BlueFission\Tests\Behavioral;

use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\Traceable;
use BlueFission\Obj;
use BlueFission\Prototypes\Statement;
use PHPUnit\Framework\TestCase;

class TraceableHost extends Obj
{
    use Traceable;
}

class TraceableTest extends TestCase
{
    public function testRecordsAreOrderedAndSelectableByOrdinalAndKey(): void
    {
        $host = new TraceableHost();
        $first = $host->recordTrace('HTTP Request', [
            new Statement(['subject' => 'request', 'predicate' => 'received']),
        ]);
        $second = $host->recordTrace('HTTP Response', [
            '{"subject":"response","predicate":"returned"}',
        ]);

        self::assertSame(2, $host->traceCount());
        self::assertSame($second, $host->trace());
        self::assertSame($first, $host->trace(0));
        self::assertSame($second, $host->trace(-1));
        self::assertSame($first, $host->trace($first->stamp()));
        self::assertSame('received', $first->describe()[0]->predicate());
        self::assertSame('returned', $second->describe()[0]->predicate());
        self::assertCount(2, $host->traceExport());
        self::assertArrayHasKey('entries', $host->traceExport()[$first->stamp()]);
    }

    public function testCustomFormatterAndCollisionHandling(): void
    {
        $host = new TraceableHost();
        $host->traceKeyFormatter(static fn ($operation) => strtolower($operation));
        $first = $host->recordTrace('Run');
        $second = $host->recordTrace('Run');

        self::assertSame('run', $first->stamp());
        self::assertSame('run-1', $second->stamp());
    }

    public function testEmptyLedgerReturnsNull(): void
    {
        $host = new TraceableHost();
        self::assertNull($host->trace());
        self::assertSame(0, $host->traceCount());
    }

    public function testRecordAcceptsStatementArrayAndJsonEntries(): void
    {
        $record = new Record('query');
        $record->add(['subject' => 'query', 'predicate' => 'issued']);
        $record->add('{"subject":"database","predicate":"returned","object":3}');

        self::assertCount(2, $record->describe());
        self::assertSame(3, $record->describe()[1]->object());
    }
}
