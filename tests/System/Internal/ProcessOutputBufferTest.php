<?php

namespace BlueFission\System\Tests\Internal;

use BlueFission\System\Internal\ProcessOutputBuffer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ProcessOutputBufferTest extends TestCase
{
    public function testSharesTheCombinedBudgetDynamicallyAcrossStreams(): void
    {
        $buffer = new ProcessOutputBuffer(10);

        $buffer->append('stdout', 'abcdefgh');
        $buffer->append('stderr', 'ij');

        $this->assertSame('abcdefgh', $buffer->stdout());
        $this->assertSame('ij', $buffer->stderr());
        $this->assertSame(10, $buffer->bytesCaptured());
        $this->assertFalse($buffer->stdoutTruncated());
        $this->assertFalse($buffer->stderrTruncated());
        $this->assertFalse($buffer->limitExceeded());
    }

    public function testDiscardsExcessBytesAndMarksOnlyTheAffectedStream(): void
    {
        $buffer = new ProcessOutputBuffer(8);

        $buffer->append('stdout', '12345');
        $buffer->append('stderr', 'abcdef');

        $this->assertSame('12345', $buffer->stdout());
        $this->assertSame('abc', $buffer->stderr());
        $this->assertSame(8, $buffer->bytesCaptured());
        $this->assertFalse($buffer->stdoutTruncated());
        $this->assertTrue($buffer->stderrTruncated());
        $this->assertTrue($buffer->limitExceeded());
    }

    public function testMarksAStreamTruncatedWhenTheBudgetWasAlreadyConsumed(): void
    {
        $buffer = new ProcessOutputBuffer(4);

        $buffer->append('stdout', 'full');
        $buffer->append('stderr', 'more');

        $this->assertSame('full', $buffer->stdout());
        $this->assertSame('', $buffer->stderr());
        $this->assertTrue($buffer->stderrTruncated());
        $this->assertSame(4, $buffer->bytesCaptured());
    }

    public function testPreservesRawBytesAndDoesNotRetainEmptyChunks(): void
    {
        $buffer = new ProcessOutputBuffer(5);
        $buffer->append('stdout', '');
        $buffer->append('stdout', "a\0b\xFF");

        $this->assertSame("a\0b\xFF", $buffer->stdout());
        $this->assertSame(4, $buffer->bytesCaptured());
        $this->assertFalse($buffer->limitExceeded());
    }

    public function testRejectsNonPositiveLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProcessOutputBuffer(0);
    }

    public function testRejectsUnknownStreams(): void
    {
        $buffer = new ProcessOutputBuffer(10);

        $this->expectException(InvalidArgumentException::class);
        $buffer->append('combined', 'data');
    }
}
