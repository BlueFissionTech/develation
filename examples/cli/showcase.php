<?php

declare(strict_types=1);

/**
 * DevElation CLI Showcase
 *
 * Run from the repository root:
 *   php examples/cli/showcase.php
 *   php examples/cli/showcase.php --delay 80
 *   php examples/cli/showcase.php --interactive
 *   php examples/cli/showcase.php --cursor
 *   php examples/cli/showcase.php --help
 */

require __DIR__ . '/../support.php';

use BlueFission\Cli\Args;
use BlueFission\Cli\Args\OptionDefinition;
use BlueFission\Cli\Console;
use BlueFission\Cli\Output\ProgressBar;
use BlueFission\Cli\Output\Screen;
use BlueFission\Cli\Output\Spinner;
use BlueFission\Cli\Output\StatusBar;
use BlueFission\Cli\Output\Table;
use BlueFission\Cli\Output\Meter;
use BlueFission\Cli\Output\Panel;
use BlueFission\Cli\Output\Support\BlockChars;
use BlueFission\Cli\Components\Checkbox;
use BlueFission\Cli\Components\Radio;
use BlueFission\Cli\Components\Option;

$args = (new Args())
    ->addOptions([
        new OptionDefinition('interactive', [
            'short' => 'i',
            'type' => 'bool',
            'default' => false,
            'description' => 'Read answers from the terminal instead of using demo input.',
        ]),
        new OptionDefinition('delay', [
            'short' => 'd',
            'type' => 'int',
            'default' => 60,
            'description' => 'Delay in milliseconds between progress steps.',
        ]),
        new OptionDefinition('cursor', [
            'type' => 'bool',
            'default' => false,
            'description' => 'Emit cursor visibility and positioning controls.',
        ]),
    ])
    ->parse($argv);

$options = $args->options();
$console = new Console();



if (!empty($options['help'])) {
    $console->writeln($args->usage());
    exit(0);
}

$interactive = (bool)($options['interactive'] ?? false);
$delay = max(0, (int)($options['delay'] ?? 60));

$pause = static function (int $milliseconds): void {
    if ($milliseconds > 0) {
        usleep($milliseconds * 1000);
    }
};

$section = static function (Console $console, string $title): void {
    $console->writeln('');
    $console->writeln($console->color('== ' . $title . ' ==', 'cyan', ['bold']));
};

// -----------------------------------------------------------------------------
// 1. Console output, capability detection, formatting, and output interception
// -----------------------------------------------------------------------------

$console->writeln($console->color('DevElation CLI Showcase', 'green', ['bold']));
$console->writeln($console->dim('A guided tour of the CLI components on general-fixes-2026.'));
$console->writeln('Color support: ' . ($console->supportsColors() ? 'enabled' : 'disabled'));

$section($console, '1. Output and formatting');

$console->writeln($console->color('Success: operation completed.', 'green'));
$console->writeln($console->color('Warning: optional feature unavailable.', 'yellow'));
$console->writeln($console->color('Error: simulated failure (not an actual error).', 'red'));
$console->writeln($console->gray('Muted text via Console::gray().'));

$capturedOutput = [];
$bufferedConsole = new Console();
$bufferedConsole->outputHandler(static function (string $output) use (&$capturedOutput): void {
    $capturedOutput[] = $output;
});
$bufferedConsole->writeln('This line was intercepted, not printed directly.');
$console->writeln('Output handler captured: ' . count($capturedOutput) . ' payload(s).');
$console->writeln('Last intercepted payload: ' . trim($bufferedConsole->lastOutput()));

// -----------------------------------------------------------------------------
// 2. Tables: titles, mixed borders, and configured content
// -----------------------------------------------------------------------------

$section($console, '2. Tables');

$rows = [
    ['Console', 'Facade methods', 'Ready'],
    ['Table', 'Configured utility', 'Ready'],
    ['ProgressBar', 'Stateful progress', 'Ready'],
    ['Spinner', 'Frame animation', 'Ready'],
];

$componentTable = new Table([
    'title' => '1. Table Name',
    'showTitle' => true,
    'colors' => ['title' => 'cyan'],
]);
$console->writeln($componentTable->renderTable(
    ['Component', 'Form', 'Status'],
    $rows,
    ['align' => ['left', 'left', 'right'], 'padding' => 1]
));

$tableStatus = (new StatusBar())
    ->set('components', (string)count($rows))
    ->set('columns', '3')
    ->set('state', 'ready');

$console->writeln($tableStatus->render());

$table = new Table([
    'headers' => ['Phase', 'Description'],
    'title' => 'Mixed border example',
    'showTitle' => true,
    'border' => ['exterior' => 'double', 'interior' => 'light'],
    'colors' => ['title' => 'cyan'],
]);
$table->content([
    ['Initialize', 'Prepare terminal and options'],
    ['Execute', 'Render and update output'],
    ['Complete', 'Report final state'],
]);
$console->writeln($console->dim('A titled table with a double exterior and light interior rules:'));
$console->writeln($table->renderConfigured());



// -----------------------------------------------------------------------------
// 3. Status and progress: facade and stateful utility forms
// -----------------------------------------------------------------------------

$section($console, '3. Status and progress');

$status = (new StatusBar())
    ->set('phase', 'processing')
    ->set('items', '4')
    ->set('mode', $interactive ? 'interactive' : 'scripted');
$console->writeln($status->render());

$console->writeln('');
$console->writeln('Battery meter:');

$battery = (new Meter(100, 12))
    ->setCurrent(76)
    ->showCount(true);

$console->writeln('Battery: ' . $battery->render());

$console->writeln('Battery meter with overflow:');

$battery->setCurrent(135);
$console->writeln('Charging: ' . $battery->render());

$console->writeln('Console::progress() facade:');
for ($step = 0; $step <= 4; $step++) {
    $console->rewriteLine($console->progress(4, $step, 28));
    $pause($delay);
}
$console->writeln('');

$console->writeln('ProgressBar utility with a pending/buffered segment:');
$progress = (new ProgressBar(10, 28))
    ->setCurrent(3)
    ->setPending(7);
$console->writeln($progress->render());
$progress->advance(2);
$console->writeln($progress->render());

// -----------------------------------------------------------------------------
// 4. Spinner and managed work lifecycle
// -----------------------------------------------------------------------------

$section($console, '4. Spinner and working lifecycle');

$spinnerInterval = max(10, $delay);
$framesPerCycle = count(BlockChars::frames());
$cycles = 10;

$spinner = $console->spinner(
    'Manual spinner',
    null,
    $spinnerInterval
);

$spinner->start();

// Display the initial frame.
$console->rewriteLine($spinner->render());

// Advance through exactly 10 complete rotations.
for ($cycle = 0; $cycle < $cycles; $cycle++) {
    for ($frame = 0; $frame < $framesPerCycle; $frame++) {
        $pause($spinnerInterval + 5);
        $console->rewriteLine($spinner->tick());
    }
}

$spinner->stop();

$console->writeln('');
$console->writeln(
    $console->color(
        "Manual spinner completed {$cycles} cycles.",
        'green'
    )
);

$console->writeln('Console::working() runs a task while managing its spinner:');
$result = $console->working(
    'Running staged work',
    static function (): Generator {
        yield 'prepare';
        usleep(80000);
        yield 'process';
        usleep(80000);
        yield 'finalize';
        return 'work-result';
    },
    80
);
$console->writeln('');
$console->writeln('Working result: ' . (string)$result);

// -----------------------------------------------------------------------------
// 5. Prompt forms: real terminal input or deterministic scripted input
// -----------------------------------------------------------------------------

$section($console, '5. Prompts');

if ($interactive) {
    $console->writeln('Interactive mode: responses are read from STDIN.');
    $name = $console->prompt('What should this run be called? ', 'CLI demo');
    $confirmed = $console->confirm('Continue to the final report?', true);
    $format = $console->choice('Choose an output format (table/json): ', [
        'table' => 'Table',
        'json' => 'JSON',
    ], 'table');
} else {
    $console->writeln($console->dim('Scripted mode supplies answers through inputHandler; no input is required.'));
    $answers = ['Demo operator', 'yes', 'json'];
    $answerIndex = 0;
    $console->inputHandler(static function (string $message) use (&$answers, &$answerIndex): string {
        return $answers[$answerIndex++] ?? '';
    });

    $name = $console->prompt('What should this run be called? ', 'CLI demo');
    $confirmed = $console->confirm('Continue to the final report?', true);
    $format = $console->choice('Choose an output format (table/json): ', [
        'table' => 'Table',
        'json' => 'JSON',
    ], 'table');
}

$console->writeln('Name: ' . $name);
$console->writeln('Confirmed: ' . ($confirmed ? 'yes' : 'no'));
$console->writeln('Format: ' . $format);

// -----------------------------------------------------------------------------
// 6. Cursor and screen controls. Opt-in because these emit terminal escape codes.
// -----------------------------------------------------------------------------

$section($console, '6. Cursor and screen controls');

$console->writeln('Cursor position escape sequence (escaped): ' . json_encode(Screen::moveCursor(5, 3)));
$console->writeln('Hide cursor sequence (escaped): ' . json_encode(Screen::hideCursor()));
$console->writeln('Show cursor sequence (escaped): ' . json_encode(Screen::showCursor()));

$console->writeln('Other screen control sequences are also available:');
$console->writeln('clear line: ' . json_encode(Screen::clearLine()));
$console->writeln('save cursor: ' . json_encode(Screen::saveCursor()));
$console->writeln('restore cursor: ' . json_encode(Screen::restoreCursor()));

if (!empty($options['cursor'])) {
    $console->writeln($console->dim('Emitting cursor controls; terminal behavior depends on terminal support.'));
    $console->write(Screen::hideCursor());
    $console->write(Screen::moveCursor(5, 3));
    $console->writeln('Cursor positioned at column 5, row 3.');
    $console->write(Screen::showCursor());
}

// -----------------------------------------------------------------------------
// 7. Panels: active, blocking, and consumer-defined shadow textures
// -----------------------------------------------------------------------------

$section($console, '7. Panels and shadow treatments');

$console->writeln((new Panel(
    "Foreground activity\nA restrained textured shadow for active interface panels.",
    ['title' => 'Active panel', 'status' => 'LIVE', 'shadow' => 'active']
))->render());

$console->writeln('');
$console->writeln((new Panel(
    "This treatment is intended for modal dialogs,\nblocking workflows, and high-priority warnings.",
    [
        'title' => 'Attention required',
        'status' => 'ACTION',
        'border' => ['exterior' => 'double', 'interior' => 'double'],
        'shadow' => 'blocking',
        'shadowDepth' => 2,
        'colors' => ['title' => 'yellow', 'status' => 'bright_cyan', 'border' => 'bright_magenta', 'shadow' => ['color' => 'cyan', 'styles' => ['bold', 'dim']]],
    ]
))->render());

$console->writeln('');
$console->writeln((new Panel(
    'Consumers can supply their own repeating texture.',
    ['title' => 'Custom shadow', 'shadow' => ['....++++', '++....++', '########']]
))->render());

$console->writeln('');
$console->writeln($console->dim(
    'The footer occupies its own panel section; status is anchored to the bottom border:'
));

$controlPanel = new Panel(
    [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
    ],
    [
        'title' => 'Panel Name',
        'width' => 104,
        'height' => 8,
        'collapsible' => true,
        'scroll' => 'auto',
        'scrollOffset' => 0,
        'footer' => '> ',
        'status' => 'phase: processing | items: 4 | mode: scripted',
        'colors' => [
            'title' => 'cyan',
            'status' => ['styles' => ['dim']],
        ],
    ]
);

$console->writeln($controlPanel->render());

$console->writeln('');
$controlPanel->collapse();
$console->writeln($controlPanel->render());

// -----------------------------------------------------------------------------
// 8. Final report and exit path
// -----------------------------------------------------------------------------

$section($console, '8. Completion');

$finalStatus = (new StatusBar())
    ->set('run', 'complete')
    ->set('operator', $name)
    ->set('format', $format)
    ->set('confirmed', $confirmed ? 'yes' : 'no');

$console->writeln($finalStatus->render());

if ($confirmed) {
    $console->writeln($console->color('Showcase completed.', 'green', ['bold']));
    exit(0);
}

$console->writeln($console->color('Showcase completed without confirmation.', 'yellow'));
exit(0);
