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
use BlueFission\Cli\Output\Components\{Screen, Viewer};
use BlueFission\Cli\Output\Elements\{TextInput, Table, Panel};
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Prompt;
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
$viewer = new Viewer();
$viewer->setContent('Testing');
$screen->addChild($viewer);
// $screen->setContent($controlPanel);

$stage->addComponent($screen);
$stage->update()->render()->draw();