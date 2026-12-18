<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

// use BlueFission\Date;
// use BlueFission\Arr;
// use BlueFission\Str;
// use BlueFission\Val;
// use BlueFission\Data\Storage\Session;

use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Input\Support\KeyCapture;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\{DisplayDriver, Draw};
use BlueFission\Cli\Output\Components\Screen;
use BlueFission\Cli\Output\Elements\{TextInput, Table, Panel};
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Stage;
use BlueFission\Cli\Console;

use BlueFission\Connections\Stdio;

$stdio = new Stdio();

Draw::init($stdio);
KeyCapture::init($stdio);

$keyInputManager = new KeyInputManager(null, false);

$displayDriver = new DisplayDriver();
$displayManager = new DisplayManager($displayDriver);

$stage = new Stage($displayManager, $keyInputManager);

$stage->setDisplayMode(Stage::STATIC_MODE);
$stage->registerInputChannel('stdio');
$stage->registerInputChannel('system');
$stage->registerInputChannel('message');

$screen = new Screen();
$console = new Console();


$console->writeln($console->color('DevElation CLI Showcase', 'green', ['bold']));
$console->writeln($console->dim('A guided tour of the CLI components on general-fixes-2026.'));
$console->writeln('Color support: ' . ($console->supportsColors() ? 'enabled' : 'disabled'));
$console->writeln($console->color('== Test ==', 'cyan', ['bold']));

$input = new TextInput("Testing...", 
	['placeholder' => 'Enter Text',
        'outline' => false,
        'color' => 'blue',
        'multiline' => false,
        'wrap' => false,
        'overflow' => 'clip'
    ]);


$table = new Table([
    'title' => '1. Table Name',
    'showTitle' => true,
    'colors' => ['title' => 'cyan'],
]);
$tableOutput = $table->renderTable(
    ['Component', 'Form', 'Status'],
    [
	    ['Console', 'Facade methods', 'Ready'],
	    ['Table', 'Configured utility', 'Ready'],
	    ['ProgressBar', 'Stateful progress', 'Ready'],
	    ['Spinner', 'Frame animation', 'Ready'],
	],
    ['align' => ['left', 'left', 'right'], 'padding' => 1]
);

$controlPanel = new Panel(
    $tableOutput,
    [
        'title' => 'Panel Name',
        'width' => 104,
        'height' => 8,
        'collapsible' => true,
        'scroll' => 'auto',
        'scrollOffset' => 0,
        'footer' => '> '.$input,
        'status' => 'phase: processing | items: 4 | mode: scripted',
        'colors' => [
            'title' => 'cyan',
            'status' => ['styles' => ['dim']],
        ],
    ]
);

$screen->setContent($controlPanel);

$stage->addComponent($screen);
$stage->update()->render()->draw();