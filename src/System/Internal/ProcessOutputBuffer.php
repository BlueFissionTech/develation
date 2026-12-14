<?php

namespace BlueFission\System\Internal;

use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;
use InvalidArgumentException;

/**
 * Internal bounded accumulator for a process's separate output streams.
 *
 * The byte budget is shared dynamically by stdout and stderr in arrival order.
 * This class does not read process pipes or supervise process lifetime.
 *
 * @internal
 */
final class ProcessOutputBuffer
{
    private string $_stdout = '';
    private string $_stderr = '';
    private bool $_stdoutTruncated = false;
    private bool $_stderrTruncated = false;
    private int $_bytesCaptured = 0;

    public function __construct(private readonly int $_maxBytes)
    {
        if ($_maxBytes <= 0) {
            throw new InvalidArgumentException('The output byte limit must be a positive integer.');
        }
    }

    /**
     * Retain as much of a chunk as remains within the combined byte budget.
     *
     * Excess bytes are discarded immediately and recorded per stream.
     */
    public function append(string $stream, string $chunk): void
    {
        if (!Arr::has(['stdout', 'stderr'], $stream, true)) {
            throw new InvalidArgumentException('The output stream must be stdout or stderr.');
        }

        if ($chunk === '') {
            return;
        }

        $remaining = Num::max(0, $this->_maxBytes - $this->_bytesCaptured);
        $chunkLength = Str::len($chunk);
        $retained = Num::min($remaining, $chunkLength);

        if ($retained > 0) {
            if ($stream === 'stdout') {
                $this->_stdout .= Str::sub($chunk, 0, $retained);
            } else {
                $this->_stderr .= Str::sub($chunk, 0, $retained);
            }

            $this->_bytesCaptured += $retained;
        }

        if ($retained < $chunkLength) {
            if ($stream === 'stdout') {
                $this->_stdoutTruncated = true;
            } else {
                $this->_stderrTruncated = true;
            }
        }
    }

    public function stdout(): string
    {
        return $this->_stdout;
    }

    public function stderr(): string
    {
        return $this->_stderr;
    }

    public function stdoutTruncated(): bool
    {
        return $this->_stdoutTruncated;
    }

    public function stderrTruncated(): bool
    {
        return $this->_stderrTruncated;
    }

    public function bytesCaptured(): int
    {
        return $this->_bytesCaptured;
    }

    public function limitExceeded(): bool
    {
        return $this->_stdoutTruncated || $this->_stderrTruncated;
    }
}
