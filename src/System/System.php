<?php 

namespace BlueFission\System;

use BlueFission\Arr;
use BlueFission\Ref;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\System\Machine;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\Traceable;
use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;

/**
 * Class System
 * This class is used to run system commands.
 */
class System implements IDispatcher {
	use Dispatches;
    use Traceable;

    public function __construct()
    {
        $this->initializeDispatches();
        $this->observeTraceBehaviors();
    }
	
	/**
	 * @var string $_response The output of the command
	 */
	protected $_response;
	/**
	 * @var string $_status
	 */
	protected $_status;
	/**
	 * @var Process $_process The process information of the command
	 */
	protected $_processes = [];
    protected array $_processTraces = [];
	/**
	 * @var int $_timeout The maximum execution time of the command in seconds
	 */
	protected $_timeout = 60;
	/**
	 * @var string $_cwd The current working directory of the command
	 */
	protected $_cwd;
	/**
	 * @var string $_output_file The file to write the command output to
	 */
	protected $_output_file;

	protected $_command;

	protected $_process;

	protected $_read_streams;

	/**
	 * Check if the command is valid before running it
	 *
	 * @param string $command
	 * @return boolean
	 * 
	 */
	public function isValidCommand($command) {
		// check is the command is a system registered command
		$command = Str::make((string)$command)->trim();

		if ($command->isEmpty()) {
			return false;
		}

		$parts = $command->split(' ')
			->filter(fn ($part) => Str::isNotEmpty($part))
			->values();
		$command = $parts[0] ?? '';

		if (Val::isEmpty($command)) {
			return false;
		}

		if (CommandLocator::find($command, ['use_shell' => false]) !== null) {
			return true;
		}

		$command = escapeshellcmd($command);
		if ( (new Machine())->getOS() == 'Windows' ) {
			$valid = shell_exec("help $command");
			// Parse the output to see if we got a help output or an error ("This command is not supported by the help utility")
			$valid = Str::is($valid) && !Str::has($valid, 'is not supported');

			return (bool)$valid;
		}

		return false;
	}

	/**
	* Execute a command
	*
	* @param string $command  The command to execute
	* @param array $options Additional options for the command
	*
	* @throws \InvalidArgumentException when $command is empty or not a string
	*/
	    protected function commandLabel(mixed $command): string
    {
        $head = is_array($command)
            ? ($command[0] ?? '')
            : (preg_split('/\\s+/', trim((string)$command), 2)[0] ?? '');

        return basename(trim((string)$head, chr(34) . chr(39)));
    }

public function run($command, $options = [])
    {
        $trace = $this->beginTrace('system.command', ['command_type' => get_debug_type($command), 'executable' => $this->commandLabel($command), 'command_length' => is_string($command) ? strlen($command) : null, 'options' => array_keys(Arr::toArray($options))]);
        try {
            $process = $this->runCommand($command, $options, $trace);
            $this->completeTrace($trace, [
                'status' => $process->status(),
                'response_type' => get_debug_type($this->_response),
                'output_length' => is_string($this->_response) ? strlen($this->_response) : null,
            ]);
            return $process;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    protected function runCommand($command, $options, ?Record $trace) {
		$this->trigger(Action::RUN);
		if (!$command) {
			$message = "Command cannot be empty!";
			$this->trigger(Event::EXCEPTION, new Meta( when: Action::RUN, info: $message));
			throw( new \InvalidArgumentException($message) );
		}

		if (!Val::isEmpty($options)) {
			Arr::make(Arr::toArray($options))
				->filter(fn ($opt) => Val::isNotNull($opt))
				->each(function ($opt) use (&$command) {
				$command .= ' ' . escapeshellarg($opt);
			});
		}

		$this->_command = $command;

		$descriptorspec = [
			0 => ["pipe", "r"],
			1 => ["pipe", "w"],
			2 => ["pipe", "w"]
		];

		if (Val::is($this->_output_file)) {
			$descriptorspec[1] = ["file", $this->_output_file, "a"];
		}

		$options = [
			'timeout' => $this->_timeout,
			'cwd' => $this->_cwd
		];

		$process = new Process($command, $this->_cwd, null, $descriptorspec, $options);
        $process->traceParent($trace);
        $this->traceChild($process);
        $this->echo($process, [Event::STARTED, Event::STOPPED, Event::ERROR]);

        // Listen to process completion to handle cleanup or additional tasks
        $process->when(Event::COMPLETE, function($event, $args) {
            $this->_status = "Process completed with output: " . $args['output'];
        });

		$this->_processes[] = $process;
		end($this->_processes)->start();
		$this->waitForProcess(end($this->_processes));

        $this->_response = end($this->_processes)->output();
        end($this->_processes)->close();

		return $process;
	}

	public function start($command, $options = [])
    {
        $trace = $this->beginTrace('system.process.start', ['command_type' => get_debug_type($command), 'executable' => $this->commandLabel($command), 'command_length' => is_string($command) ? strlen($command) : null, 'options' => array_keys(Arr::toArray($options))]);
        try {
            return $this->startCommand($command, $options, $trace);
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    protected function startCommand($command, $options, ?Record $trace)
    {
        $this->trigger(Action::START);

        if (!$command) {
        	$message = "Command cannot be empty!";
        	$this->trigger(Event::EXCEPTION, new Meta(when: Action::START, info: $message));
            throw( new \InvalidArgumentException($message) );
        }

        if (!Val::isEmpty($options)) {
            Arr::make(Arr::toArray($options))
                ->filter(fn ($opt) => Val::isNotNull($opt))
                ->each(function ($opt) use (&$command) {
                $command .= ' ' . escapeshellarg($opt);
            });
        }

        $this->_command = $command;

        $descriptorspec = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        if (Val::is($this->_output_file)) {
            $descriptorspec[1] = ["file", $this->_output_file, "a"];
        }

        $options = [
            'timeout' => $this->_timeout,
            'cwd' => $this->_cwd
        ];

        $process = new Process($command, $this->_cwd, null, $descriptorspec, $options);
        $process->traceParent($trace);
        $this->traceChild($process);

        // Echo process events
        $this->echo($process, [Event::STARTED, Event::STOPPED, Event::ERROR]);

        // Setup listening to completion
        $process->when(Event::COMPLETE, function($event, $args) {
            $this->_status = "Process completed with output: " . $args['output'];
        });

        $processId = uniqid('process_');
        $this->_processes[$processId] = $process;        end($this->_processes)->start();
        $this->completeTrace($trace, ['process_id' => $processId, 'status' => 'started']);
        unset($this->_processTraces[$processId]);

        // Make the streams non-blocking
        // stream_set_blocking(end($this->_processes)->pipes(1), false);
        // stream_set_blocking(end($this->_processes)->pipes(2), false);

        // Add the streams to _read_streams
        $this->_read_streams[] = end($this->_processes)->pipes(1);
        $this->_read_streams[] = end($this->_processes)->pipes(2);

        $this->_response = '';

        return $processId;
    }

    public function stop($processId) {
		if (Arr::hasKey($this->_processes, $processId)) {
			$this->_processes[$processId]->stop();
			$this->trigger(Event::STOPPED);
		}
    }

    public function readAvailableOutput($processId) {
	    if (Arr::hasKey($this->_processes, $processId)) {
	        $read_streams = [$this->_processes[$processId]->pipes(1), $this->_processes[$processId]->pipes(2)];
	        $write_streams = null;
	        $except_streams = null;
	        $output = '';

	        while (stream_select($read_streams, $write_streams, $except_streams, 0, 200000) > 0) {
            foreach ($read_streams as $stream) {
                $output .= Ref::resource($stream)->read();
            }
        }

	        return $output;
	    }
	    return false;
	}


	public function writeInput($processId, $input) {
	    if (Arr::hasKey($this->_processes, $processId)) {
	        $process = $this->_processes[$processId];//['process'];
	        Ref::resource($process->pipes(0))->write($input);
	    }
	}

	public function readOutput($processId) {
	    if (Arr::hasKey($this->_processes, $processId)) {
	        $process = $this->_processes[$processId];//['process'];
	        return Ref::resource($process->pipes(1))->read();
	    }
	    return false;
	}

	public function isOutputAvailable(int $processId): bool
	{
	    $process = $this->_processes[$processId] ?? null;

	    if (!$process) {
	        return false;
	    }

	    $status = stream_get_meta_data($process->pipes(1));
	    return !$status['eof'];
	}

	/**
	 * Get the process information of the command
	 *
	 * @return Process
	 */
	public function process() {
		return array_pop( $this->_processes );
	}

	/**
	* Get the command that was run
	*
	* @return string
	*/
	public function getCommand()
	{
		return $this->_command;
	}

	/**
	* Set or get the working directory
	*
	* @param string $cwd
	*/
	public function cwd($cwd = null)
	{
		if ( $cwd ) {
	    	$this->_cwd = $cwd;
		}

		return $this->_cwd;
	}

	/**
	* Get or set the timeout
	*
	* @return int
	*/
	public function timeout($timeout)
	{
		if ( $timeout ) {
			$this->_timeout = $timeout;
		}

		return $this->_timeout;
	}

	/**
	* Set or get the output file
	*
	* @param string $output_file
	*/
	public function outputFile($output_file)
	{
		if ( $output_file ) {
			$this->_output_file = $output_file;
		}
		return $this->_output_file;
	}

	/**
	* Get the response of the command
	*
	* @return mixed string|boolean response of the command or false if command was run in background
	*/
	public function response() {
		if (Val::isNotEmpty($this->_response)) {
			return $this->_response;
		}
		return false;
	}

	/**
	* Get the message
	*
	* @return string message
	*/
	public function status() {
		return $this->_status;
	}

	protected function waitForProcess(Process $process): void
	{
		$deadline = microtime(true) + $this->_timeout;

		while ($process->status() === Process::STATUS_RUNNING) {
			if (microtime(true) >= $deadline) {
				break;
			}

			usleep(10000);
		}
	}
}
