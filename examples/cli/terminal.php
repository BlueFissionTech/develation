<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Input\Support\KeyCapture;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\DisplayDriver;
use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Cli\Stage;
use BlueFission\Cli\Output\Components\Screen;
use BlueFission\Cli\Output\Panel;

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

$screen->setContent($controlPanel->render());

$stage->addComponent($screen);
$stage->update()->render()->draw();