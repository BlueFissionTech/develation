<?php

namespace BlueFission\\System\\Tests;

use BlueFission\\System\\Result;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;
use ReflectionProperty;

class ResultTest extends TestCase
{
    public function testExposesTheApprovedImmutableResultShape(): void
    {
        $result = new Result(
            Result::OUTCOME_EXITED,
            7,
            "stdout\\0bytes",
            "stderr",
            false,
            false,
            false,
            true,
        );

        $this->assertSame(Result::OUTCOME_EXITED, $result->outcome);
        $this->assertSame(7, $result->exitCode);
        $this->assertSame("stdout\\0bytes", $result->stdout);
        $this->assertSame('stderr', $result->stderr);
        $this->assertFalse($result->stdoutTruncated);
        $this->assertFalse($result->stderrTruncated);
        $this->assertFalse($result->terminationRequested);
        $this->assertTrue($result->terminationConfirmed);

        foreach ([
            'outcome',
            'exitCode',
            'stdout',
            'stderr',
            'stdoutTruncated',
            'stderrTruncated',
            'terminationRequested',
            'terminationConfirmed',
        ] as $property) {
            $this->assertTrue((new ReflectionProperty(Result::class, $property))->isReadOnly());
        }
    }

    public function testAcceptsTimeoutWithUnconfirmedTermination(): void
    {
        $result = new Result(
            Result::OUTCOME_TIMED_OUT,
            null,
            'partial stdout',
            'partial stderr',
            true,
            false,
            true,
            false,
        );

        $this->assertSame(Result::OUTCOME_TIMED_OUT, $result->outcome);
        $this->assertFalse($result->terminationConfirmed);
        $this->assertTrue($result->stdoutTruncated);
    }

    public function testAcceptsOutputLimitWithConfirmedTermination(): void
    {
        $result = new Result(
            Result::OUTCOME_OUTPUT_LIMIT,
            143,
            'captured',
            '',
            true,
            false,
            true,
            true,
        );

        $this->assertSame(Result::OUTCOME_OUTPUT_LIMIT, $result->outcome);
        $this->assertSame(143, $result->exitCode);
        $this->assertTrue($result->terminationConfirmed);
    }

    public function testStartFailureHasNoExitOrTerminationState(): void
    {
        $result = new Result(
            Result::OUTCOME_START_FAILED,
            null,
            '',
            '',
            false,
            false,
            false,
            false,
        );

        $this->assertSame(Result::OUTCOME_START_FAILED, $result->outcome);
        $this->assertNull($result->exitCode);
    }

    public function testRejectsUnknownOutcome(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Result('unknown', null, '', '', false, false, false, false);
    }

    public function testRejectsExitedOutcomeWithoutConfirmedTermination(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Result(Result::OUTCOME_EXITED, 0, '', '', false, false, false, false);
    }

    public function testRejectsTimeoutWithoutTerminationRequest(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Result(Result::OUTCOME_TIMED_OUT, null, '', '', false, false, false, false);
    }
}
