# System Tools

System tools cover CLI interactions, OS-level process control, machine inspection, and async helpers. Most components are behavior-aware so you can listen for state changes or events.


## CLI utility colors

CLI utilities accept semantic ANSI color settings in a `colors` configuration group. A setting can be a color name or an array containing `color` and `styles`. ANSI sequences are emitted only when color support is available.

```php
use BlueFission\Cli\Util\Meter;
use BlueFission\Cli\Util\ProgressBar;
use BlueFission\Cli\Util\Spinner;
use BlueFission\Cli\Util\StatusBar;

$progress = new ProgressBar(100, config: [
    'colors' => [
        'fill' => 'cyan',
        'pending' => 'gray',
        'empty' => 'gray',
        'delimiter' => 'gray',
    ],
]);

$meter = new Meter(config: [
    'colors' => [
        'filled' => 'yellow',
        'reserve' => 'yellow',
        'boundary' => 'red',
        'overflow' => 'red',
    ],
]);

$spinner = new Spinner(label: 'Loading', config: [
    'colors' => ['spinner' => 'magenta'],
]);

$status = new StatusBar([
    'colors' => [
        'text' => 'gray',
        'pipes' => ['color' => 'gray', 'styles' => ['dim']],
        'items' => [
            'tick' => ['label' => 'cyan', 'value' => 'green'],
        ],
    ],
]);
```

Status item colors may be a single color for the whole section or an array with separate `label` and `value` settings. Partial color updates inherit unspecified class defaults, including nested status-item settings. The same configuration can be changed after construction with `$utility->config(['colors' => [...]]);`.

## Key Areas

- `Cli`: terminal utilities (Console, Args, Ansi, Table, ProgressBar, Prompt, Cursor).
- `System`: process control and machine details (`Process`, `System`, `Machine`) plus binary discovery (`CommandLocator`).
- `Async`: promises, forks, sockets, and basic async helpers.
- `IPC`: lightweight inter-process communication helper.

## Quick Start: CLI Output

```php
use BlueFission\Cli\Console;

$console = new Console();
$console->writeln($console->color('Starting up', 'green'));
$console->writeln($console->table(['Key', 'Value'], [
    ['mode', 'cli'],
    ['status', 'ready'],
]));
```

## Quick Start: Process Execution

```php
use BlueFission\System\Process;

$process = new Process('php -v');
$process->start();
$output = $process->output();
$process->stop();

echo $output;
```

## Quick Start: Command Locator

```php
use BlueFission\System\CommandLocator;

$ffmpeg = CommandLocator::find('ffmpeg');
if ($ffmpeg) {
    // enable optional media tooling
}
```

## Related

CLI utilities are documented in `src/Cli` and integrate with `Behavioral` events.
Async helpers live in `src/Async`.
