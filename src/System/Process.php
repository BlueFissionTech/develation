<?php

namespace BlueFission\System;

use BlueFission\Arr;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\Traceable;
use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Connections\Stdio;
use BlueFission\Data\FileSystem;
use BlueFission\Flag;
use BlueFission\Num;
use BlueFission\Ref;
use BlueFission\Str;

/**
 * Class Process is a wrapper class for the PHP proc_open function
 * and is used to start, manage and stop a system process.
 */
class Process implements IDispatcher
{
    public const STATUS_NOT_STARTED = 'Process has not started.';
    public const STATUS_RUNNING = 'Process is running.';
    public const STATUS_EXITED = 'Process has exited.';
    public const STATUS_START_FAILED = 'Process failed to start.';
    public const STATUS_CLOSED = 'Process is closed.';
    public const STATUS_UNKNOWN = 'Process status unavailable.';

    use Dispatches;
    use Traceable;

    /**
     * The command to be executed
     *
     * @var string|array
     */
    protected $_command;

    /**
     * The working directory for the command to be executed in
     *
     * @var string
     */
    protected $_cwd;

    /**
     * The environment variables for the command to be executed with
     *
     * @var array
     */
    protected $_env;

    /**
     * The descriptorspec for the command to be executed with
     *
     * @var array
     */
    protected $_descriptorspec;

    /**
     * The options for the command to be executed with
     *
     * @var array
     */
    protected $_options;

    /**
     * An array of pipes for the command to be executed with
     *
     * @var array
     */
    protected $_pipes = [];

    /**
     * Private variable that holds the default pipe specifications for the process.
     *
     * @var array
     */
    private $_spec = [
        0 => ["pipe", "r"],  // stdin is a pipe that the child will read from
        1 => ["pipe", "w"],  // stdout is a pipe that the child will write to
        2 => ["pipe", "a"], // stderr is a file to write to
    ];

    /**
     * The process resource created by proc_open
     *
     * @var resource
     */
    protected $_process;

    /**
     * The status of the process
     *
     * @var array
     */
    protected $_status;

    /**
     * Terminal exit code captured while polling process status.
     *
     * @var int|null
     */
    protected $_exitCode = null;

    /** Whether the last attempt to create a process failed. */
    protected bool $_startFailed = false;

    /** Root-child abort observation; never describes descendants. */
    protected ?string $_terminationOutcome = null;

    protected ?Record $_processTrace = null;

    /**
     * Whether the process resource has already been closed.
     *
     * @var bool
     */
    protected $_closed = false;

    /**
     * The output of the process
     *
     * @var string
     */
    protected $_output;

    /**
     * Whether to use file-based output capture for Windows.
     *
     * @var bool
     */
    protected $_windowsSafeMode = false;

    /**
     * Temporary stdout file used in Windows safe mode.
     *
     * @var string|null
     */
    protected $_stdoutFile = null;

    /**
     * Temporary stderr file used in Windows safe mode.
     *
     * @var string|null
     */
    protected $_stderrFile = null;

    /**
     * Constructs a new instance of the Process class with the given command, cwd, env, descriptorspec, and options
     *
     * @param string|array $command The command to be executed
     * @param string|null $cwd The working directory for the command to be executed in
     * @param array|null $env The environment variables for the command to be executed with
     * @param array $descriptorspec The descriptorspec for the command to be executed with
     * @param array $options The options for the command to be executed with
     */
    public function __construct($command, $cwd = null, $env = null, $descriptorspec = null, $options = [])
    {
        $this->initializeDispatches();
        $this->observeTraceBehaviors();
        $options = Arr::make($options);
        $this->_command = $command;
        $this->_cwd = $cwd ?? getcwd();
        $this->_env = $env;
        $this->_descriptorspec = $descriptorspec ?? $this->_spec;
        $this->_options = $options->val();
        $windowsSafe = $options['windows_safe'] ?? $options['windowsSafe'] ?? false;
        $this->_windowsSafeMode = $this->isWindows() && Flag::parseBool($windowsSafe, false);

        $this->trigger(Event::INITIALIZED, new Meta(
            when: Event::INITIALIZED,
            info: 'Process wrapper initialized with command configuration.',
            data: [
                'capability' => 'process',
                'stage' => 'initialized',
                'operation' => 'initialize',
                'command_type' => get_debug_type($this->_command),
            ],
            src: $this
        ));
    }

    public function __get($name)
    {
        if ('process' == $name) {
            return $this->_process;
        }

        return null;
    }

    /**
     * Starts the process execution
     */
    public function start()
    {
        if ($this->_processTrace instanceof Record) {
            $this->completeTrace($this->_processTrace, ['status' => 'restarted'], ['outcome' => 'restarted']);
        }
        $this->_processTrace = $this->beginTrace('process.start', [
            'command_type' => get_debug_type($this->_command),
            'cwd' => $this->_cwd,
        ]);

        $this->_exitCode = null;
        $this->_closed = false;
        $this->_startFailed = false;
        $this->_terminationOutcome = null;
        $this->_status = null;
        $descriptorSpec = $this->_descriptorspec;
        if ($this->_windowsSafeMode) {
            $this->prepareWindowsSafeCapture();
            $descriptorSpec = [
                0 => $this->_descriptorspec[0] ?? ["pipe", "r"],
                1 => ["file", $this->_stdoutFile, "a"],
                2 => ["file", $this->_stderrFile, "a"],
            ];
        }

        try {
            $this->_process = $this->open($descriptorSpec);
        } catch (\Throwable $exception) {
            $this->_process = false;
            $this->_startFailed = true;
            $this->completeTrace($this->_processTrace, null, ['stage' => 'start'], $exception);
            $this->_processTrace = null;
            $this->closeOwnedPipes();
            $this->cleanupWindowsSafeCapture();
            try {
                $this->trigger(Event::ERROR, new Meta(when: Action::CONNECT, info: 'Error starting process'));
            } catch (\Throwable $listenerException) {
                // An error observer must not replace the original start failure.
            }
            throw $exception;
        }
        try {
            $this->trigger(Action::CONNECT);

            if (Ref::is($this->_process)) {
                $this->trigger(Event::LOAD, new Meta(
                    when: Event::LOAD,
                    info: 'Operating-system process resource loaded.',
                    data: [
                        'capability' => 'process',
                        'stage' => 'loaded',
                        'operation' => 'start',
                    ],
                    src: $this
                ));
                $this->trigger(Event::STARTED);
                // Make the streams non-blocking
                if (Arr::hasKey($this->_pipes, 1) && Ref::is($this->_pipes[1])) {
                    stream_set_blocking($this->_pipes[1], false);
                }
                if (Arr::hasKey($this->_pipes, 2) && Ref::is($this->_pipes[2])) {
                    stream_set_blocking($this->_pipes[2], false);
                }
                $this->trigger(Event::CONNECTED);
            } else {
                $message = "Error starting process";
                $this->_startFailed = true;
                $this->closeOwnedPipes();
                $this->cleanupWindowsSafeCapture();
                error_log($message);
                $this->trigger(Event::ERROR, new Meta(when: Action::CONNECT, info: $message));
            }
        } catch (\Throwable $exception) {
            if (Ref::is($this->_process)) {
                $this->_startFailed = true;
                try {
                    $this->abortStartedProcess();
                } catch (\Throwable $cleanupFailure) {
                    // The start-observer failure remains primary.
                }
            }
            throw $exception;
        }

        if (!Ref::is($this->_process)) {
            $this->completeTrace($this->_processTrace, ['status' => self::STATUS_START_FAILED], ['outcome' => 'failure']);
            $this->_processTrace = null;
        }
        return $this;
    }

    /**
     * Open the configured process. Kept separate so start failures can be tested
     * without executing a command or relying on platform-specific failure modes.
     */
    protected function open(array $descriptorSpec)
    {
        return proc_open($this->_command, $descriptorSpec, $this->_pipes, $this->_cwd, $this->_env, $this->_options);
    }

    public function pipes($index = 1)
    {
        return $this->_pipes[$index];
    }

    /**
     * Gets the output of the process
     *
     * @return string The output of the process
     */
    public function output()
    {
        $this->trigger(Action::READ);
        $this->trigger(State::READING);
        if ($this->_windowsSafeMode && $this->_stdoutFile && FileSystem::fileExists($this->_stdoutFile)) {
            $this->_output = (string)FileSystem::fileContents($this->_stdoutFile);
        } else {
            $this->_output = Arr::hasKey($this->_pipes, 1) ? Stdio::readInput($this->_pipes[1]) : '';
        }
        $this->trigger(Event::READ);

        return $this->_output;
    }

    /**
     * Method used to retrieve the status of the process.
     *
     * @return bool|string True while running, false after an observed exit, or
     *                     a diagnostic for an unavailable process resource.
     */
    public function status(): string
    {
        if (!Ref::is($this->_process)) {
            if ($this->_startFailed) {
                return self::STATUS_START_FAILED;
            }

            return $this->_closed ? self::STATUS_CLOSED : self::STATUS_NOT_STARTED;
        }

        $result = $this->result();
        if ($result === true) {
            return self::STATUS_RUNNING;
        }
        if ($result === false) {
            if ($this->_processTrace instanceof Record) {
                $this->completeTrace($this->_processTrace, [
                    'status' => self::STATUS_EXITED,
                    'exit_code' => $this->_exitCode,
                ], ['stage' => 'exited']);
                $this->_processTrace = null;
            }
            return self::STATUS_EXITED;
        }

        return self::STATUS_UNKNOWN;
    }

    /**
     * Returns the legacy low-level process observation.
     *
     * @return bool|string True while running, false after an observed exit, or
     *                     a diagnostic for an unavailable process resource.
     */
    public function result()
    {
        if (!Ref::is($this->_process)) {
            return $this->_startFailed ? 'Error starting process'
                : ($this->_closed ? 'Process is closed' : 'Process has not started');
        }

        $this->_status = proc_get_status($this->_process);
        if ($this->_status) {
            if (!$this->_status['running'] && Num::isInt($this->_status['exitcode']) && $this->_status['exitcode'] >= 0) {
                $this->_exitCode ??= $this->_status['exitcode'];
            }

            return $this->_status['running'];
        } else {
            if ($this->_windowsSafeMode && $this->_stderrFile && FileSystem::fileExists($this->_stderrFile)) {
                return (string)FileSystem::fileContents($this->_stderrFile);
            }
            return Arr::hasKey($this->_pipes, 2) ? Ref::resource($this->_pipes[2])->read(2096) : '';
        }
    }

    /**
     * Stop the running process
     * @return self
     */
    public function stop()
    {
        $failure = null;
        try {
            $this->trigger(Action::STOP);
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        $pipeFailure = $this->closeOwnedPipes(true);
        $failure ??= $pipeFailure;
        $hasProcess = Ref::is($this->_process);
        if ($hasProcess) {
            try {
                $status = proc_close($this->_process);
                if ($status >= 0) {
                    $this->_exitCode = $status;
                }
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }
        $this->_closed = true;
        try {
            $this->cleanupWindowsSafeCapture();
        } catch (\Throwable $exception) {
            $failure ??= $exception;
        }
        if ($hasProcess) {
            try {
                $this->trigger(Event::STOPPED);
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }

            try {
                $this->trigger(Event::UNLOAD, new Meta(
                    when: Event::UNLOAD,
                    info: 'Operating-system process resource unloaded after stop.',
                    data: [
                        'capability' => 'process',
                        'stage' => 'unloaded',
                        'operation' => 'stop',
                    ],
                    src: $this
                ));
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }

        if ($this->_processTrace instanceof Record) {
            $this->completeTrace($this->_processTrace, ['exit_code' => $this->_exitCode, 'status' => $this->status()], ['stage' => 'stopped'], $failure);
            $this->_processTrace = null;
        }
        if ($failure) {
            throw $failure;
        }

        return $this;
    }

    /**
     * Close the process resource
     * @return int The observed exit code, or -1 when no exit code is available.
     */
    public function close()
    {
        if ($this->_closed) {
            return $this->_exitCode ?? -1;
        }

        $failure = null;
        try {
            $this->trigger(Action::DISCONNECT);
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        $pipeFailure = $this->closeOwnedPipes();
        $failure ??= $pipeFailure;
        $hasProcess = Ref::is($this->_process);
        $status = -1;
        if ($hasProcess) {
            try {
                $status = proc_close($this->_process);
                if ($status >= 0) {
                    $this->_exitCode = $status;
                }
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }
        $this->_closed = true;
        try {
            $this->cleanupWindowsSafeCapture();
        } catch (\Throwable $exception) {
            $failure ??= $exception;
        }
        if ($hasProcess) {
            try {
                $this->trigger(Event::DISCONNECTED);
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }

            try {
                $this->trigger(Event::UNLOAD, new Meta(
                    when: Event::UNLOAD,
                    info: 'Operating-system process resource unloaded after close.',
                    data: [
                        'capability' => 'process',
                        'stage' => 'unloaded',
                        'operation' => 'close',
                    ],
                    src: $this
                ));
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }

        try {
            $this->trigger(Event::FINALIZED, new Meta(
                when: Event::FINALIZED,
                info: 'Process wrapper finalized.',
                data: [
                    'capability' => 'process',
                    'stage' => 'finalized',
                    'operation' => 'close',
                ],
                src: $this
            ));
        } catch (\Throwable $exception) {
            $failure ??= $exception;
        }

        try {
            $this->finalizeDispatches();
        } catch (\Throwable $exception) {
            $failure ??= $exception;
        }

        if ($this->_processTrace instanceof Record) {
            $this->completeTrace($this->_processTrace, ['exit_code' => $this->_exitCode ?? $status, 'status' => $this->status()], ['stage' => 'closed'], $failure);
            $this->_processTrace = null;
        }
        if ($failure) {
            throw $failure;
        }

        return $hasProcess ? ($this->_exitCode ?? $status) : -1;
    }

    /** Close only pipes supplied by the owned process attempt. */
    private function closeOwnedPipes(bool $notifyDisconnected = false): ?\Throwable
    {
        $failure = null;
        foreach ($this->_pipes as $pipe) {
            if (Ref::is($pipe)) {
                try {
                    Ref::resource($pipe, ['owned' => true])->close();
                    if ($notifyDisconnected) {
                        $this->trigger(Event::DISCONNECTED);
                    }
                } catch (\Throwable $exception) {
                    $failure ??= $exception;
                }
            }
        }

        return $failure;
    }

    /** Best-effort, bounded abort of the owned root child after start observation fails. */
    private function abortStartedProcess(): void
    {
        try {
            $this->closeOwnedPipes();
        } catch (\Throwable $cleanupFailure) {
            // Continue the bounded root abort even if pipe cleanup itself fails.
        }

        try {
            $status = proc_get_status($this->_process);
            if (!is_array($status) || $status['running']) {
                if (@proc_terminate($this->_process)) {
                    $this->_terminationOutcome = 'requested';
                    $deadline = microtime(true) + 0.5;
                    do {
                        usleep(10000);
                        $status = proc_get_status($this->_process);
                    } while (is_array($status) && $status['running'] && microtime(true) < $deadline);
                } else {
                    $this->_terminationOutcome = 'request_failed';
                }
            }

            if (is_array($status) && !$status['running']) {
                if (isset($status['exitcode']) && is_int($status['exitcode']) && $status['exitcode'] >= 0) {
                    $this->_exitCode = $status['exitcode'];
                }
                $closedExit = proc_close($this->_process);
                if ($this->_exitCode === null && $closedExit >= 0) {
                    $this->_exitCode = $closedExit;
                }
                $this->_closed = true;
                $this->_terminationOutcome = 'confirmed';
            }
        } catch (\Throwable $cleanupFailure) {
            // Cleanup must not replace the original start-observer failure.
        }

        try {
            $this->cleanupWindowsSafeCapture();
        } catch (\Throwable $cleanupFailure) {
            // The original start-observer failure remains primary.
        }
    }

    /**
     * Check if the runtime OS is Windows.
     *
     * @return bool
     */
    protected function isWindows(): bool
    {
        return Str::make(PHP_OS)->upper()->startsWith('WIN');
    }

    /**
     * Initialize temporary files for safe output capture on Windows.
     *
     * @return void
     */
    protected function prepareWindowsSafeCapture(): void
    {
        $this->_stdoutFile = tempnam(sys_get_temp_dir(), 'bf_proc_out_');
        $this->_stderrFile = tempnam(sys_get_temp_dir(), 'bf_proc_err_');
    }

    /**
     * Remove temporary files created for Windows safe capture.
     *
     * @return void
     */
    protected function cleanupWindowsSafeCapture(): void
    {
        if ($this->_stdoutFile && FileSystem::fileExists($this->_stdoutFile)) {
            @unlink($this->_stdoutFile);
        }
        if ($this->_stderrFile && FileSystem::fileExists($this->_stderrFile)) {
            @unlink($this->_stderrFile);
        }

        $this->_stdoutFile = null;
        $this->_stderrFile = null;
    }
}
