<?php

namespace BlueFission\Tests\Connections;

use BlueFission\Connections\Connection;
use BlueFission\IObj;
use BlueFission\Behavioral\Behaviors\State;
use PHPUnit\Framework\TestCase;

class TraceableTestConnection extends Connection
{
    protected function _open(): void
    {
        $this->_connection = new \stdClass();
        $this->status(self::STATUS_CONNECTED);
    }

    protected function _close(): void
    {
        $this->_connection = null;
        $this->perform(State::DISCONNECTED);
    }

    public function query($query = null): IObj
    {
        $this->_result = $query;
        return $this;
    }
}

class ConnectionTraceTest extends TestCase
{
    public function testConnectionTracingIsDisabledByDefault(): void
    {
        $connection = new TraceableTestConnection();

        $connection->open();
        $connection->close();

        self::assertFalse($connection->traceEnabled());
        self::assertSame(0, $connection->traceCount());
        self::assertSame([], $connection->traceExport());
    }

    public function testOpenAndCloseAreRecordedAsLifecycleSpans(): void
    {
        $connection = new TraceableTestConnection();
        $connection->enableTrace();

        $connection->open();
        $connection->close();

        $traces = $connection->traceExport();

        self::assertCount(2, $traces);
        self::assertSame('connection.open', array_values($traces)[0]['operation']);
        self::assertSame('connection.close', array_values($traces)[1]['operation']);
        self::assertSame('completed', array_values($traces)[0]['metadata']['outcome']);
        self::assertSame('completed', array_values($traces)[1]['metadata']['outcome']);
    }
}
