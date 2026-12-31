<?php

namespace BlueFission\Tests\Behavioral;

use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\Traceable;
use BlueFission\Obj;
use BlueFission\Prototypes\Statement;
use BlueFission\Semantics\Classification;
use BlueFission\Semantics\Predicate;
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
        $host->enableTrace();
        $first = $host->recordTrace('HTTP Request', [
            new Statement(['type' => Statement::QUERY, 'primary' => Classification::SELF, 'predicate' => Predicate::CAPTURED]),
        ]);
        $second = $host->recordTrace('HTTP Response', [
            '{"type":"declaration","primary":"response","predicate":"raises"}',
        ]);

        self::assertSame(2, $host->traceCount());
        self::assertSame($second, $host->trace());
        self::assertSame($first, $host->trace(0));
        self::assertSame($second, $host->trace(-1));
        self::assertSame($first, $host->trace($first->stamp()));
        self::assertSame(Predicate::CAPTURED, $first->describe()[0]->predicate());
        self::assertSame(Predicate::RAISES, $second->describe()[0]->predicate());
        self::assertCount(2, $host->traceExport());
        self::assertArrayHasKey('entries', $host->traceExport()[$first->stamp()]);
    }

    public function testCustomFormatterAndCollisionHandling(): void
    {
        $host = new TraceableHost();
        $host->enableTrace();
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

    public function testTracingIsDisabledByDefaultAndCanBeCleared(): void
    {
        $host = new TraceableHost();

        self::assertFalse($host->traceEnabled());
        self::assertNull($host->beginTrace('ignored'));
        self::assertNull($host->recordTrace('ignored'));
        self::assertSame(0, $host->traceCount());
        self::assertSame([], $host->traceExport());
        $host->traceChild(new TraceableHost());
        self::assertSame([], $host->traceChildren());

        $host->enableTrace();
        $record = $host->recordTrace('retained');
        self::assertInstanceOf(Record::class, $record);
        self::assertSame(1, $host->traceCount());

        $host->disableTrace();
        self::assertSame(1, $host->traceCount());
        self::assertNull($host->recordTrace('ignored-after-disable'));

        $host->traceClear();
        self::assertSame(0, $host->traceCount());
    }

    public function testRecordAcceptsStatementArrayAndJsonEntries(): void
    {
        $record = new Record('query');
        $record->add(['type' => Statement::QUERY, 'primary' => Classification::SELF, 'predicate' => Predicate::CAPTURED]);
        $record->add('{"type":"declaration","primary":"database","predicate":"has","referent":3}');

        self::assertCount(2, $record->describe());
        self::assertSame(3, $record->describe()[1]->referent());
    }

    public function testRecordProjectsToCanonicalNestedStatement(): void
    {
        $record = new Record('storage.read');
        $record->stamp('storage-read-1');
        $record->add([
            'type' => Statement::DECLARATION,
            'primary' => Classification::SELF,
            'predicate' => Predicate::HAS,
            'referent' => 'row:42',
        ]);

        $statement = $record->toStatement();
        $this->assertSame(Statement::DECLARATION, $statement->type());
        $this->assertSame('storage-read-1', $statement->primary());
        $this->assertSame(Predicate::HAS, $statement->predicate());
        $this->assertInstanceOf(Statement::class, $statement->referent()['statements'][0]);
        $this->assertIsArray($statement->toArray()['referent']['statements'][0]);
    }

    public function testLifecycleSpansCaptureRequestResponseAndBehaviorEvents(): void
    {
        $host = new TraceableHost();
        $host->enableTrace();
        $host->observeTraceBehaviors();
        $record = $host->beginTrace('application.request', [
            'method' => 'GET',
            'path' => '/health',
        ]);
        $host->dispatch(Event::ERROR);
        $host->dispatch(Action::RUN);
        $host->dispatch(State::STATE_CHANGING, new Meta(data: ['from' => 'idle', 'to' => 'running']));
        $host->completeTrace($record, ['status' => 500], ['outcome' => 'failure']);

        self::assertSame('application.request', $record->operation());
        self::assertSame(TraceableHost::class, $record->describe()[0]->source()['@type']);
        self::assertSame(spl_object_id($host), $record->describe()[0]->source()['@object_id']);
        self::assertSame(Statement::QUERY, $record->describe()[0]->type());
        self::assertSame('failure', $record->traceMetadata()['outcome']);
        self::assertArrayHasKey('duration_ms', $record->traceMetadata());
        self::assertCount(5, $record->describe());
        self::assertSame(Predicate::RAISES, $record->describe()[2]->predicate());
        self::assertSame('idle', $record->describe()[3]->referent()['context']['from']);
        self::assertNull($host->traceActive());
    }

    public function testScopedContextIsClosedByDefaultAndPropagatesOnlyWhenOpened(): void
    {
        $parent = new TraceableHost();
        $child = new TraceableHost();
        $parent->enableTrace();
        $child->enableTrace();

        $parent->contextScope('application:alpha');
        $parent->contextValue('private-token', 'not-shared');
        $parent->contextFieldScope('private-token', 'process:private');
        $parent->contextValue('request-id', 'req-42');
        $parent->contextValue('ephemeral', 'first-request');
        $parent->contextVisibility('ephemeral', 'open', 'down');
        $parent->contextVisibility('request-id', 'open', 'down');
        $parent->traceChild($child);
        self::assertNull($child->contextValue('request-id'));
        $child->contextImport($parent->contextExport('down'), true);

        self::assertNull($child->contextValue('private-token'));
        self::assertSame('process:private', $parent->contextFieldScope('private-token'));
        self::assertSame('req-42', $child->contextValue('request-id'));
        self::assertSame('first-request', $child->contextValue('ephemeral'));
        $child->contextValue('request-id', 'service-local');
        self::assertSame('service-local', $child->contextValue('request-id'));

        $parent->contextRemove('ephemeral');
        $child->contextImport($parent->contextExport('down'), true);
        $refresh = $child->beginTrace('service.next-request');
        self::assertNull($child->contextValue('ephemeral'));
        $child->completeTrace($refresh);
        $child->contextScope('service:catalog');
        $child->contextValue('result-count', 3);
        $child->contextVisibility('result-count', 'open', 'up');
        $span = $child->beginTrace('service.call');
        $child->completeTrace($span);
        $parent->contextImport($child->contextExport('up'));

        self::assertSame(3, $parent->contextValue('result-count'));
        self::assertSame('req-42', $parent->contextValue('request-id'));
        self::assertSame('application:alpha', $parent->contextScope());
        self::assertSame('service:catalog', $child->contextScope());
    }

    public function testTraceAggregationPreservesNestedHostStructure(): void
    {
        $application = new TraceableHost();
        $service = new TraceableHost();
        $application->enableTrace();
        $service->enableTrace();

        $parent = $application->beginTrace('application.request');
        $application->traceChild($service);
        $child = $service->beginTrace('service.call');
        $nested = $service->beginTrace('service.instance.call');
        $service->completeTrace($nested, ['status' => 'nested']);
        $service->completeTrace($child, ['status' => 'ok']);

        $application->completeTrace($parent, ['status' => 'ok']);

        $otherParent = $application->beginTrace('application.other-request');
        $service->traceParent($otherParent);
        $otherChild = $service->beginTrace('service.other-call');
        $service->completeTrace($otherChild, ['status' => 'other']);
        $application->completeTrace($otherParent, ['status' => 'ok']);

        $tree = $application->traceAggregate([], true);
        self::assertCount(1, $tree['children']);
        self::assertSame(TraceableHost::class, $tree['children'][0]['host']);
        self::assertSame($parent->stamp(), $child->traceMetadata()['parent_stamp']);
        self::assertCount(5, $application->traceAggregate());
        $requestTree = $application->traceRequestAggregate($parent, true);
        self::assertCount(1, $requestTree['children']);
        self::assertCount(2, $requestTree['children'][0]['records']);
    }
}
